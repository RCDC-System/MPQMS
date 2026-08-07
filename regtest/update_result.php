<?php
	include_once("../config/auth_ndtlis.php");
	include_once("../config/db_config.php");
	$mpAjax = !empty($_REQUEST['ajax']);
	if(!$mpAjax){ include_once("../includes/css-jquery.php"); }
	// Backend permission enforcement for result entry (mirrors the UI gate).
	include_once("../config/mpq_validate.php");
	// RBAC matrix: Administrator + RCDC/NDTL labs may enter results; BFDA/DRA (acl 7) is read-only.
	mpq_require_role(array(1,2), $mpAjax);
	mpq_csrf_check($mpAjax);

	// Result entry only happens from the edit page; don't trust the stale session flag.
	$par = 2;
	$_SESSION['par'] = $par;
	$uid=$_SESSION['users'];

	// --- Server-side guard: reject malformed/empty posts before the UPDATE loop. Only the
	// record identity is enforced here; individual result cells stay optional by design
	// (the workflow allows saving partially-entered result grids). ---
	include_once("../config/mpq_validate.php");
	mpq_guard(array('regid'=>'Record','rid'=>'Result rows'), $mpAjax);

	$regid=mysqli_real_escape_string($connection,$_REQUEST["regid"]);

	$rid   = $_POST['rid']   ?? array();
	$obs   = $_POST['obs']   ?? array();
	$std   = $_POST['std']   ?? array();
	$rslt  = $_POST['rslt']  ?? array();
	$appv  = $_POST['appv']  ?? array();
	$dot   = $_POST['dot']   ?? array();
	$tby   = $_POST['tby']   ?? array();
	$apvby = $_POST['apvby'] ?? array();
	$rmk   = $_POST['rmk']   ?? array();
	// Escape every posted value to prevent SQL injection via the result-grid arrays.
	$esc = function($arr, $i) use ($connection){ return mysqli_real_escape_string($connection, (string)(isset($arr[$i]) ? $arr[$i] : '')); };
	$uidE = mysqli_real_escape_string($connection, $uid);
	$now  = date('Y-m-d H:i:s');
	// RBAC matrix: result Approval is an Administrator-only action. Labs (NDTL/NMRL) may enter
	// observations/standards/results but must NOT set the approval verdict or approver — those
	// columns are left untouched for non-admins so a stored approval cannot be forged/overwritten.
	$mpIsAdmin = ((int)($_SESSION['acl'] ?? 0) === 1);
	$qry = "";
	for($i=0;$i<count($rid);$i++){
		$e_dot=$esc($dot,$i); $e_tby=$esc($tby,$i); $e_obs=$esc($obs,$i); $e_std=$esc($std,$i);
		$e_rslt=$esc($rslt,$i); $e_appv=$esc($appv,$i); $e_apvby=$esc($apvby,$i); $e_rmk=$esc($rmk,$i); $e_rid=$esc($rid,$i);
		if($mpIsAdmin){
			$qry .= "UPDATE labresulttable SET testDate='$e_dot',testedBy='$e_tby',observation='$e_obs',standard='$e_std',result='$e_rslt',approval='$e_appv',approvedBy='$e_apvby', remarks='$e_rmk',entryUser='$uidE',entrytimestamp='$now' WHERE resultID='$e_rid';";
		} else {
			$qry .= "UPDATE labresulttable SET testDate='$e_dot',testedBy='$e_tby',observation='$e_obs',standard='$e_std',result='$e_rslt', remarks='$e_rmk',entryUser='$uidE',entrytimestamp='$now' WHERE resultID='$e_rid';";
		}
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
		mysqli_close($commondb);
		mysqli_close($connection);

		if($mpAjax){ header('Content-Type: application/json'); echo json_encode(array('status'=>'success','message'=>'Updated Successfully!!')); exit; }

		$lnk = "registration.php?par=$par&rid=$regid";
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