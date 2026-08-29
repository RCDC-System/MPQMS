<?php
	//error_reporting(0);	
	include_once("../config/auth_ndtlis.php");
	include_once("../config/db_config.php");
	$mpAjax = !empty($_REQUEST['ajax']);
	if(!$mpAjax){ include_once("../includes/css-jquery.php"); }
	// Backend permission enforcement for status/final-result updates (mirrors the UI gate).
	include_once("../config/mpq_validate.php");
	// RBAC matrix: Administrator + RCDC/NDTL labs may update; BFDA/DRA (acl 7) is read-only.
	mpq_require_role(array(1,2), $mpAjax);
	mpq_csrf_check($mpAjax);
	// Status / final-result updates only happen from the edit page; don't trust the stale session flag.
	$par = 2;
	$_SESSION['par'] = $par;
	$uid=$_SESSION['users'];
	$qry = "";

	$rid=mysqli_real_escape_string($connection,$_REQUEST["rid"]);
	$type=mysqli_real_escape_string($connection,$_REQUEST["type"]);

	// --- Server-side required-field validation (mirrors form2/form4 `required` fields) ---
	include_once("../config/mpq_validate.php");
	mpq_guard(array('rid'=>'Record','type'=>'Type'), $mpAjax);
	if($type == "ssts"){ mpq_guard(array('sts'=>'Acceptance status','recDate'=>'Received Date'), $mpAjax); }
	if($type == "frslt"){ mpq_guard(array('rslt'=>'Final Result'), $mpAjax); }

	if($type == "ssts"){
		$sts=mysqli_real_escape_string($connection,$_REQUEST["sts"]);
		$recDate=mysqli_real_escape_string($connection,$_REQUEST["recDate"]);
		$rmks=mysqli_real_escape_string($connection,$_REQUEST["rmks"]);
		$chk = mysqli_num_rows(mysqli_query($connection,"SELECT * FROM samplestatustable WHERE registrationID='$rid'"));
		if($chk == 0){	$qry .= "INSERT INTO samplestatustable VALUES('$rid','$sts','$recDate','$rmks','$uid','".date('Y-m-d H:i:s')."')";	}
		else {	$qry .= "UPDATE samplestatustable SET status='$sts', receiveDate='$recDate', remarks='$rmks',entryUser='$uid',entryTimestamp='".date('Y-m-d H:i:s')."' WHERE registrationID='$rid'";	}
	}

	if($type == "frslt"){
		$rslt=mysqli_real_escape_string($connection,$_REQUEST["rslt"]);
		$rmks=mysqli_real_escape_string($connection,$_REQUEST["rmks"]);
		$chk = mysqli_num_rows(mysqli_query($connection,"SELECT * FROM finalresulttable WHERE registrationID='$rid'"));
		if($chk == 0){	$qry .= "INSERT INTO finalresulttable VALUES('$rid','$rslt','$rmks','$uid','".date('Y-m-d H:i:s')."')";	}
		else {	$qry .= "UPDATE finalresulttable SET result='$rslt', remarks='$rmks',entryUser='$uid',entryTimestamp='".date('Y-m-d H:i:s')."' WHERE registrationID='$rid'";	}
	}

	// Atomicity: wrap the whole multi-statement batch in a transaction so a mid-batch
	// failure rolls back cleanly (and, under PHP 8.2 mysqli exceptions, degrades to a
	// graceful error instead of a fatal). Success behaviour is unchanged.
	$mpOk = false;
	mysqli_begin_transaction($connection);
	try {
		mysqli_multi_query($connection,$qry);
		while(mysqli_more_results($connection) && mysqli_next_result($connection)){;}
		mysqli_commit($connection);
		$mpOk = true;
	} catch(\Throwable $e){ mysqli_rollback($connection); }
	if($mpOk){
		while(mysqli_more_results($connection) && mysqli_next_result($connection)){;}

		// On final-result approval: archive the read-only report PDF (req 3) and email the
		// BFDA MPD focal person the final outcome + acknowledgement (reqs 4 & 6).
		// Wrapped/buffered so a PDF or mail failure can never break the save.
		if($type == "frslt"){
			ob_start();
			require_once(__DIR__."/report_lib.php");
			$adir = mpqms_docroot()."/MPQMS/reports_archive";
			try {
				if(!is_dir($adir)){ @mkdir($adir, 0775, true); }
				// Write-once / versioned naming: never overwrite an already-archived report
				// (immutability). A re-approval writes report_<rid>_v2.pdf, _v3.pdf, ...
				$base = $adir."/report_".$rid;
				$file = $base.".pdf";
				if(file_exists($file)){ $v = 2; while(file_exists($base."_v".$v.".pdf")){ $v++; } $file = $base."_v".$v.".pdf"; }
				mpqms_render_report($rid, $connection, $commondb, 'F', $file);
				if(file_exists($file) && filesize($file) > 0){
					// Integrity checksum sidecar + best-effort read-only (effective on *nix).
					$sha = hash_file('sha256', $file);
					@file_put_contents($file.".sha256", $sha."  ".basename($file)."\n");
					@chmod($file, 0444);
					// Long-term traceability: index the immutable report (client/test/batch/timestamp/
					// SHA-256/URI/lock) in the DB so clients can retrieve it and auditors can verify it.
					require_once(__DIR__."/report_archive_index.php");
					mpqms_index_archived_report($connection, $rid, $file, $sha, $rslt, $uid);
				} else {
					throw new \Exception("archived PDF missing or empty: ".$file);
				}
			} catch(\Throwable $e) {
				// Archiving must never break approval, but the failure must be recorded.
				@file_put_contents($adir."/archive_errors.log", date('Y-m-d H:i:s')." rid=".$rid." ERROR: ".$e->getMessage()."\n", FILE_APPEND);
			}
			try {
				require_once(__DIR__."/notify_mail.php");
				mpqms_notify_final_result($rid, $rslt, $connection, $commondb);
			} catch(\Throwable $e) { /* notification must never break approval */ }
			ob_end_clean();
		}

		mysqli_close($commondb);
		mysqli_close($connection);

		if($mpAjax){ header('Content-Type: application/json'); echo json_encode(array('status'=>'success','message'=>'Updated Successfully!!')); exit; }

		$lnk = "registration.php?par=$par&rid=$rid";

		echo("<input type='hidden' name='lnk' id='lnk' value='$lnk'/>");
?>
	<script>
		$(function() {
			var lnk = $('#lnk').val();
			Swal.fire({
				icon: 'success',
				confirmButtonText: 'Close',
				text: 'Updated Successfully!!',
				showCloseButton: true
			})
			.then(function (result) { window.location = lnk; })
		});
	</script>		
<?php }	else{
	if($mpAjax){ header('Content-Type: application/json'); echo json_encode(array('status'=>'error','message'=>'Failed to Update!! '.mysqli_error($connection))); exit; }
	echo mysqli_error($connection); ?>
	<script>
		$(function() {
			var lnk = $('#lnk').val();
			Swal.fire({
				icon: 'error',
				confirmButtonText: 'Close',
				text: 'Failed to Update!!',
				showCloseButton: true
			})
			.then(function (result) { window.location = lnk; })
		});
	</script>
<?php } ?>
	
