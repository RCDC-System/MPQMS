<?php
/*
 * MPQMS mail retry-queue processor.
 * Retries any notification/reset emails that failed to send (e.g. SMTP was
 * briefly unreachable).  Run it on a schedule for automatic retries:
 *
 *   Windows Task Scheduler (every 5 min):
 *     C:\xampp\php\php.exe C:\xampp\htdocs\MPQMS\regtest\mail_queue.php
 *   cron (every 5 min): use "5-minute interval" cron expression running:
 *     /usr/bin/php /var/www/MPQMS/regtest/mail_queue.php
 *
 * It also runs opportunistically after any successful send, so a working
 * mailbox drains the backlog on its own.
 */
require_once(dirname(__DIR__).'/includes/mailer.php');

// CLI (cron) is unrestricted; a browser hit requires an authenticated admin session.
if(PHP_SAPI !== 'cli'){
	if(session_status() === PHP_SESSION_NONE){ session_start(); }
	if(!isset($_SESSION['users']) || (int)($_SESSION['acl'] ?? 0) !== 1){
		http_response_code(403);
		exit('Forbidden');
	}
	header('Content-Type: text/plain');
}

$r = mpqms_mail_flush_queue(200);
echo "[".date('Y-m-d H:i:s')."] mail queue: processed {$r['processed']}, delivered {$r['delivered']}\n";
?>
