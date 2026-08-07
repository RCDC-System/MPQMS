<?php
/*
 * MPQMS shared mail delivery engine.
 * ---------------------------------------------------------------------------
 * Production-ready, dependency-free SMTP sender (TLS/SSL/AUTH LOGIN) with
 * connection timeout, automatic retries, an on-disk retry queue, and error
 * logging.  All settings come from config/mail_config.php (which itself reads
 * environment variables), so no credentials are hardcoded.
 *
 * Public API:
 *   mpqms_mail_cfg()                                  -> resolved config array
 *   mpqms_send_mail($to, $subject, $body, $opts=[])   -> ['delivered'=>bool,'status'=>..,'error'=>..,'attempts'=>n]
 *   mpqms_mail_flush_queue($max = 25)                 -> retries queued messages (cron / opportunistic)
 *
 * $opts keys: cc, high_priority(bool), request_receipt(bool), reply_to,
 *             context(string, for logs), no_queue(bool)
 */

if(!function_exists('mpqms_mail_cfg')){
	function mpqms_mail_cfg(){
		$cfg = @include(dirname(__DIR__).'/config/mail_config.php');
		if(!is_array($cfg)){ $cfg = array(); }
		return $cfg;
	}
}

if(!function_exists('mpqms_mail_dir')){
	function mpqms_mail_dir($sub){
		$d = dirname(__DIR__).'/email/'.$sub;
		if(!is_dir($d)){ @mkdir($d, 0775, true); }
		return $d;
	}
}

if(!function_exists('mpqms_mail_log')){
	function mpqms_mail_log($line){
		@file_put_contents(mpqms_mail_dir('').'/mail_error.log', '['.date('Y-m-d H:i:s').'] '.$line."\n", FILE_APPEND);
	}
}

if(!function_exists('mpqms_mime_header')){
	function mpqms_mime_header($s){
		return preg_match('/[\x80-\xff]/', $s) ? '=?UTF-8?B?'.base64_encode($s).'?=' : $s;
	}
}

/* -------------------------------------------------------------------------
 * Low-level SMTP conversation. Returns true on a 250 for the final DATA.
 * ---------------------------------------------------------------------- */
if(!function_exists('mpqms_smtp_deliver')){
	function mpqms_smtp_deliver($smtp, $from, $fromName, $to, $ccList, $subject, $body, $extraHeaders, &$err){
		$host    = $smtp['host'] ?? '';
		$port    = (int)($smtp['port'] ?? 587);
		$enc     = strtolower($smtp['encryption'] ?? 'tls');   // tls | ssl | none
		$timeout = (int)($smtp['timeout'] ?? 15);
		$err     = '';

		if($host === ''){ $err = 'no SMTP host configured'; return false; }

		$remote = ($enc === 'ssl' ? 'ssl://' : '').$host.':'.$port;
		$ctx = stream_context_create(array('ssl'=>array('verify_peer'=>false,'verify_peer_name'=>false,'allow_self_signed'=>true)));
		$fp = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $ctx);
		if(!$fp){ $err = "connect failed to $remote: $errstr ($errno)"; return false; }
		stream_set_timeout($fp, $timeout);

		$read = function() use ($fp, &$err){
			$data = '';
			while(($line = fgets($fp, 515)) !== false){
				$data .= $line;
				$meta = stream_get_meta_data($fp);
				if(!empty($meta['timed_out'])){ $err = 'read timeout'; return $data; }
				// final line of a (possibly multi-line) reply has a space at index 3
				if(strlen($line) < 4 || $line[3] === ' '){ break; }
			}
			return $data;
		};
		$cmd = function($c) use ($fp, $read){ if($c !== null){ fwrite($fp, $c."\r\n"); } return $read(); };
		$code = function($r){ return substr(ltrim($r), 0, 3); };

		$r = $read();
		if($code($r) !== '220'){ $err = 'greeting: '.trim($r); fclose($fp); return false; }

		$ehloName = $_SERVER['SERVER_NAME'] ?? (gethostname() ?: 'localhost');
		$r = $cmd("EHLO ".$ehloName);
		if($code($r) !== '250'){
			$r = $cmd("HELO ".$ehloName);
			if($code($r) !== '250'){ $err = 'EHLO/HELO: '.trim($r); fclose($fp); return false; }
		}

		if($enc === 'tls'){
			$r = $cmd("STARTTLS");
			if($code($r) !== '220'){ $err = 'STARTTLS: '.trim($r); fclose($fp); return false; }
			$ok = @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT
				| (defined('STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT') ? STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT : 0)
				| (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT') ? STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT : 0));
			if($ok !== true){ $err = 'TLS negotiation failed'; fclose($fp); return false; }
			$r = $cmd("EHLO ".$ehloName);
			if($code($r) !== '250'){ $err = 'EHLO after TLS: '.trim($r); fclose($fp); return false; }
		}

		if(!empty($smtp['auth']) && ($smtp['username'] ?? '') !== ''){
			$r = $cmd("AUTH LOGIN");
			if($code($r) !== '334'){ $err = 'AUTH LOGIN: '.trim($r); fclose($fp); return false; }
			$r = $cmd(base64_encode($smtp['username']));
			if($code($r) !== '334'){ $err = 'AUTH user: '.trim($r); fclose($fp); return false; }
			$r = $cmd(base64_encode($smtp['password'] ?? ''));
			if($code($r) !== '235'){ $err = 'auth failed: '.trim($r); fclose($fp); return false; }
		}

		$r = $cmd("MAIL FROM:<$from>");
		if($code($r) !== '250'){ $err = 'MAIL FROM: '.trim($r); fclose($fp); return false; }

		$rcpts = array_merge(array($to), is_array($ccList) ? $ccList : array());
		foreach($rcpts as $rc){
			$rc = trim($rc); if($rc === ''){ continue; }
			$r = $cmd("RCPT TO:<$rc>");
			if(!in_array($code($r), array('250','251'), true)){ $err = "RCPT $rc: ".trim($r); fclose($fp); return false; }
		}

		$r = $cmd("DATA");
		if($code($r) !== '354'){ $err = 'DATA: '.trim($r); fclose($fp); return false; }

		$headers  = "Date: ".date('r')."\r\n";
		$headers .= "Message-ID: <".date('YmdHis').".".bin2hex(random_bytes(6))."@".$ehloName.">\r\n";
		$headers .= "From: ".mpqms_mime_header($fromName)." <$from>\r\n";
		$headers .= "To: <$to>\r\n";
		if(!empty($ccList)){
			$headers .= "Cc: ".implode(', ', array_map(function($c){ return '<'.trim($c).'>'; }, $ccList))."\r\n";
		}
		$headers .= "Subject: ".mpqms_mime_header($subject)."\r\n";
		$headers .= "MIME-Version: 1.0\r\n";
		$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
		$headers .= "Content-Transfer-Encoding: 8bit\r\n";
		$headers .= $extraHeaders;

		// Normalise to CRLF and dot-stuff (RFC 5321).
		$msgBody = str_replace(array("\r\n", "\r", "\n"), "\n", $body);
		$msgBody = str_replace("\n", "\r\n", $msgBody);
		$msgBody = preg_replace('/(^|\r\n)\./', '$1..', $msgBody);

		fwrite($fp, $headers."\r\n".$msgBody."\r\n.\r\n");
		$r = $read();
		if($code($r) !== '250'){ $err = 'message rejected: '.trim($r); fclose($fp); return false; }

		@fwrite($fp, "QUIT\r\n"); @fclose($fp);
		return true;
	}
}

/* -------------------------------------------------------------------------
 * High-level send: applies method/retries/queue and returns a status array.
 * ---------------------------------------------------------------------- */
if(!function_exists('mpqms_send_mail')){
	function mpqms_send_mail($to, $subject, $body, $opts = array()){
		$cfg = mpqms_mail_cfg();
		$to  = trim($to);

		$ccList = array();
		if(!empty($opts['cc']))            { $ccList[] = $opts['cc']; }
		if(!empty($cfg['cc_email']))       { $ccList[] = $cfg['cc_email']; }

		$from     = $cfg['from_email'] ?? 'noreply@localhost';
		$fromName = $cfg['from_name'] ?? 'MPQMS';
		$method   = strtolower($cfg['method'] ?? 'smtp');
		$smtp     = $cfg['smtp'] ?? array();
		$hostSet  = trim($smtp['host'] ?? '') !== '';

		// Extra headers (priority / read-receipt / reply-to)
		$extra = '';
		if(!empty($opts['high_priority'])){
			$extra .= "X-Priority: 1 (Highest)\r\nImportance: High\r\nX-MSMail-Priority: High\r\n";
		}
		if(!empty($opts['request_receipt']) || !empty($cfg['request_receipt'])){
			$extra .= "Disposition-Notification-To: <$from>\r\nReturn-Receipt-To: <$from>\r\n";
		}
		if(!empty($opts['reply_to'])){ $extra .= "Reply-To: <".trim($opts['reply_to']).">\r\n"; }

		$masterOn = !isset($cfg['enabled']) ? true : (bool)$cfg['enabled'];

		// Decide the active transport.
		$transport = 'log';
		if($masterOn && $to !== ''){
			if($method === 'smtp' && $hostSet)      { $transport = 'smtp'; }
			else if($method === 'mail')             { $transport = 'mail'; }
		}

		$delivered = false; $error = ''; $attempts = 0;

		if($transport === 'smtp'){
			$maxRetries = max(1, (int)($cfg['max_retries'] ?? 3));
			for($attempts = 1; $attempts <= $maxRetries; $attempts++){
				$e = '';
				$delivered = mpqms_smtp_deliver($smtp, $from, $fromName, $to, $ccList, $subject, $body, $extra, $e);
				if($delivered){ break; }
				$error = $e;
				mpqms_mail_log("attempt $attempts/$maxRetries to $to failed: $e".(!empty($opts['context'])?" [".$opts['context']."]":''));
				if($attempts < $maxRetries){ usleep(400000 * $attempts); }   // linear backoff
			}
			if(!$delivered && empty($opts['no_queue']) && !empty($cfg['retry_queue'])){
				mpqms_mail_enqueue(array(
					'to'=>$to, 'cc'=>$ccList, 'subject'=>$subject, 'body'=>$body,
					'extra'=>$extra, 'from'=>$from, 'fromName'=>$fromName,
					'context'=>$opts['context'] ?? '', 'queued_at'=>date('Y-m-d H:i:s'), 'tries'=>$attempts
				));
			}
		}
		else if($transport === 'mail'){
			$attempts = 1;
			$hdr = "From: ".mpqms_mime_header($fromName)." <$from>\r\n";
			if(!empty($ccList)){ $hdr .= "Cc: ".implode(', ', $ccList)."\r\n"; }
			$hdr .= "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n".$extra;
			$delivered = @mail($to, $subject, $body, $hdr);
			if(!$delivered){ $error = 'mail() returned false (no MTA?)'; }
		}
		else {
			$attempts = 0; $error = ($to === '') ? 'no recipient' : 'email disabled / not configured';
		}

		// When a genuine send succeeds, opportunistically drain any backlog.
		if($delivered && $transport === 'smtp'){ @mpqms_mail_flush_queue(10); }

		$status = ($transport === 'log') ? 'LOGGED_ONLY'
				: ($delivered ? 'DELIVERED' : 'FAILED'.(!empty($cfg['retry_queue']) && $transport==='smtp' ? ' (queued for retry)' : ''));

		return array('delivered'=>$delivered, 'status'=>$status, 'error'=>$error, 'attempts'=>$attempts, 'transport'=>$transport, 'to'=>$to);
	}
}

if(!function_exists('mpqms_mail_enqueue')){
	function mpqms_mail_enqueue($item){
		$dir = mpqms_mail_dir('queue');
		@file_put_contents($dir.'/'.date('YmdHis').'_'.bin2hex(random_bytes(4)).'.json', json_encode($item));
	}
}

if(!function_exists('mpqms_mail_flush_queue')){
	// Retry queued messages. Successful ones are removed; permanently failing
	// ones (after ~20 total tries) are moved to email/failed/ so the queue drains.
	function mpqms_mail_flush_queue($max = 25){
		$cfg = mpqms_mail_cfg();
		$smtp = $cfg['smtp'] ?? array();
		if(trim($smtp['host'] ?? '') === '' || !((bool)($cfg['enabled'] ?? true))){ return array('processed'=>0,'delivered'=>0); }

		$dir = mpqms_mail_dir('queue');
		$files = glob($dir.'/*.json');
		if(!$files){ return array('processed'=>0,'delivered'=>0); }
		sort($files);
		$processed = 0; $delivered = 0;
		$from = $cfg['from_email'] ?? 'noreply@localhost';
		$fromName = $cfg['from_name'] ?? 'MPQMS';

		foreach($files as $f){
			if($processed >= $max){ break; }
			$processed++;
			$item = json_decode(@file_get_contents($f), true);
			if(!is_array($item)){ @unlink($f); continue; }
			$e = '';
			$ok = mpqms_smtp_deliver($smtp, $item['from'] ?? $from, $item['fromName'] ?? $fromName,
				$item['to'], $item['cc'] ?? array(), $item['subject'], $item['body'], $item['extra'] ?? '', $e);
			if($ok){
				$delivered++;
				@unlink($f);
				mpqms_mail_log("queue: delivered to ".$item['to'].(!empty($item['context'])?" [".$item['context']."]":''));
			} else {
				$item['tries'] = (int)($item['tries'] ?? 0) + 1;
				if($item['tries'] >= 20){
					@rename($f, mpqms_mail_dir('failed').'/'.basename($f));
					mpqms_mail_log("queue: giving up on ".$item['to']." after ".$item['tries']." tries: $e");
				} else {
					@file_put_contents($f, json_encode($item));
					mpqms_mail_log("queue: retry to ".$item['to']." failed (try ".$item['tries']."): $e");
				}
			}
		}
		return array('processed'=>$processed, 'delivered'=>$delivered);
	}
}
?>
