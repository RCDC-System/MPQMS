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
		$to  = trim($cfg['focal_email'] ?? '');
		$res = mpqms_send_mail($to, $subject, $body, array(
			'high_priority'   => $isNonComply,       // Non-Complies -> instant high-priority to the focal person
			'request_receipt' => true,
			'context'         => 'outcome reg '.$regid.' ('.$outcome.')'
		));
		$sent  = $res['delivered'];
		$error = $res['error'];

		// Delivery acknowledgement / audit trail (the official-communication record).
		$stamp = date('Y-m-d H:i:s');
		$ackStatus = $res['status'].' via '.$res['transport'].' after '.$res['attempts'].' attempt(s)';
		$ack =
			"=== MPQMS OUTCOME NOTIFICATION ===\n".
			"Timestamp      : ".$stamp."\n".
			"Registration   : ".$regid."\n".
			"To             : ".($to !== '' ? $to : '(not configured)')."\n".
			"Subject        : ".$subject."\n".
			"Delivery status: ".$ackStatus.($error ? " - ".$error : "")."\n".
			"----- MESSAGE -----\n".$body."\n";

		$dir = mpqms_mail_outbox_dir();
		@file_put_contents($dir.'/report_'.$regid.'_'.date('Ymd_His').'.txt', $ack);
		@file_put_contents($dir.'/outbox.log', "[$stamp] reg $regid outcome=$outcome to=".($to?:'(none)')." status=$ackStatus\n", FILE_APPEND);

		return array('status'=>$ackStatus, 'outcome'=>$outcome, 'sent'=>$sent);
	}
}
?>
