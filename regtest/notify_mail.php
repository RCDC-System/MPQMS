<?php
/*
 * MPQMS final-outcome email notification (requirements 4 & 6).
 * After a test result is verified & approved (final result saved), notify the
 * BFDA MPD focal person of the outcome (Complies / Non-Complies), flagging
 * Non-Complies for prompt regulatory action, and record a delivery
 * acknowledgement in the outbox log as the official communication trail.
 */

if(!function_exists('mpqms_mail_outbox_dir')){
	function mpqms_mail_outbox_dir(){
		$base = dirname(__DIR__).'/email/outbox';
		if(!is_dir($base)){ @mkdir($base, 0775, true); }
		return $base;
	}
}

if(!function_exists('mpqms_notify_final_result')){
	function mpqms_notify_final_result($regid, $result, $connection, $commondb){
		$regid = intval($regid);
		$cfg = @include(dirname(__DIR__).'/config/mail_config.php');
		if(!is_array($cfg)){ $cfg = array('enabled'=>false,'method'=>'log'); }

		// Gather sample context for the message.
		$row = mysqli_fetch_row(mysqli_query($connection, "SELECT sampleID,batchNo,pharmaClaim,pharmaOther,labelClaim FROM registrationtable WHERE registrationID='$regid'"));
		$sid   = $row[0] ?? '';
		$batch = $row[1] ?? '';
		$pcl   = ($row[2] ?? '') === 'Others' ? ($row[3] ?? '') : ($row[2] ?? '');
		$label = $row[4] ?? '';
		list($frmks) = mysqli_fetch_row(mysqli_query($connection, "SELECT remarks FROM finalresulttable WHERE registrationID='$regid'"));

		$isNonComply = (strcasecmp(trim($result), 'Does not comply') === 0);
		$outcome = $isNonComply ? 'NON-COMPLIES' : (strcasecmp(trim($result),'Complies')===0 ? 'COMPLIES' : strtoupper($result));

		$subject = 'MPQMS Test Outcome ['.$outcome.'] - Sample '.$sid.($isNonComply ? ' - REGULATORY ACTION REQUIRED' : '');
		$body =
			"This is an official communication from the National Medicinal Products Testing Laboratory (MPQMS).\n\n".
			"A laboratory test result has been verified and approved with the following final outcome:\n\n".
			"  Final Outcome   : ".$outcome."\n".
			"  Sample ID       : ".$sid."\n".
			"  Batch Number    : ".$batch."\n".
			"  Pharma Claim    : ".$pcl."\n".
			"  Label Claim Amt : ".$label."\n".
			"  Remarks         : ".($frmks ?? '')."\n\n".
			($isNonComply
				? "This sample DOES NOT COMPLY. Prompt regulatory action by the BFDA MPD focal person is requested.\n\n"
				: "This sample COMPLIES with the applicable standards.\n\n").
			"The official analytical report is retained in the MPQMS report archive.\n";

		// Deliver via the shared, config-driven SMTP engine (real send + retries + queue).
		require_once(dirname(__DIR__).'/includes/mailer.php');

		// -------- Duplicate prevention (idempotency) --------
		// One official approved outcome -> one notification. A page refresh, double-click, repeated
		// request or re-save of the SAME approved outcome must NOT re-send. (A changed outcome or a
		// prior FAILED attempt is still allowed to notify — see mpqms_notification_already_sent().)
		require_once(__DIR__.'/notification_log.php');
		if(mpqms_notification_already_sent($connection, $regid, $outcome)){
			@file_put_contents(mpqms_mail_outbox_dir().'/outbox.log', "[".date('Y-m-d H:i:s')."] reg $regid outcome=$outcome SKIPPED — already notified (duplicate prevented)\n", FILE_APPEND);
			mpqms_log_notification($connection, $regid, $sid, '(duplicate)', $outcome, 'FINAL_OUTCOME', 'SKIPPED_DUPLICATE', null, 'Already notified for this approved outcome', 0);
			return array('status'=>'skipped_duplicate', 'outcome'=>$outcome, 'sent'=>false, 'recipients'=>array());
		}

		// Build the recipient list. A NON-COMPLIANT (verified & approved) result is a real-time
		// regulatory alert dispatched to BOTH the MPD and BFDA focal officers, in addition to the
		// standing focal address. Complies/other outcomes keep the existing single-focal
		// notification unchanged (backward compatible). Each address is emailed individually
		// (the SMTP engine takes one recipient per call) and de-duplicated case-insensitively.
		$recipients = array();
		$focal = trim($cfg['focal_email'] ?? '');
		if($focal !== ''){ $recipients[] = $focal; }
		if($isNonComply){
			foreach(array('mpd_focal_email','bfda_focal_email') as $k){
				$addr = trim($cfg[$k] ?? '');
				if($addr !== ''){ $recipients[] = $addr; }
			}
		}
		$seen = array();
		$recipients = array_values(array_filter($recipients, function($a) use (&$seen){ $l = strtolower($a); if($l === '' || isset($seen[$l])){ return false; } $seen[$l] = 1; return true; }));

		$stamp = date('Y-m-d H:i:s');
		$dir   = mpqms_mail_outbox_dir();

		// Fail-safe fallback (never throws): a Non-Compliant outcome with no configured focal
		// officer is logged as a warning so the missing config is visible without breaking approval.
		if($isNonComply && empty($recipients)){
			@file_put_contents($dir.'/outbox.log', "[$stamp] WARNING reg $regid NON-COMPLIANT but no MPD/BFDA/focal email is configured — regulatory alert NOT dispatched\n", FILE_APPEND);
		}

		// Dispatch to each officer.
		$statusList = array();
		$anySent = false;
		foreach($recipients as $addr){
			$res = mpqms_send_mail($addr, $subject, $body, array(
				'high_priority'   => $isNonComply,   // Non-Complies -> instant high-priority regulatory alert
				'request_receipt' => true,
				'context'         => 'outcome reg '.$regid.' ('.$outcome.')'
			));
			$anySent = $anySent || $res['delivered'];
			$statusList[$addr] = $res['status'].' via '.$res['transport'].' after '.$res['attempts'].' attempt(s)'.($res['error'] ? ' - '.$res['error'] : '');
			// Acknowledgement/delivery record (Phase 11). We only know "Sent"/"Logged"/"Failed" from
			// the SMTP submit — delivery_status stays NULL (never falsely claim "Delivered").
			$normStatus = $res['delivered'] ? 'SENT' : strtoupper((string)$res['status']);
			mpqms_log_notification($connection, $regid, $sid, $addr, $outcome, 'FINAL_OUTCOME', $normStatus, null, ($res['error'] ?: null), (int)$res['attempts']);
		}

		// Delivery acknowledgement / audit trail (the official-communication record).
		$toLine    = empty($recipients) ? '(not configured)' : implode(', ', $recipients);
		$ackStatus = empty($statusList) ? 'not dispatched (no recipient)'
		           : implode(' | ', array_map(function($a, $s){ return $a.': '.$s; }, array_keys($statusList), array_values($statusList)));
		$ack =
			"=== MPQMS OUTCOME NOTIFICATION ===\n".
			"Timestamp      : ".$stamp."\n".
			"Registration   : ".$regid."\n".
			"Outcome        : ".$outcome.($isNonComply ? '  (REGULATORY ALERT -> MPD + BFDA)' : '')."\n".
			"To             : ".$toLine."\n".
			"Subject        : ".$subject."\n".
			"Delivery status: ".$ackStatus."\n".
			"----- MESSAGE -----\n".$body."\n";

		@file_put_contents($dir.'/report_'.$regid.'_'.date('Ymd_His').'.txt', $ack);
		@file_put_contents($dir.'/outbox.log', "[$stamp] reg $regid outcome=$outcome to=".$toLine." status=".$ackStatus."\n", FILE_APPEND);

		return array('status'=>$ackStatus, 'outcome'=>$outcome, 'sent'=>$anySent, 'recipients'=>$recipients);
	}
}
?>
