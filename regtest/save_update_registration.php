<?php
	include_once("../config/auth_ndtlis.php");
	include_once("../config/db_config.php");
	$mpAjax = !empty($_REQUEST['ajax']);
	if(!$mpAjax){ include_once("../includes/css-jquery.php"); }   // AJAX responses must be pure JSON
	// Backend permission enforcement (not just the UI-hidden Save button): only the
	// Registration & Result workflow participants — Administrator, Lab (NDTL/NMRL) and
	// BFDA — may write. Every real MPQMS user has acl in {1,2,7}, so this blocks only
	// unauthorised/tampered principals, exactly as delete.php / view.php already do.
	include_once("../config/mpq_validate.php");
	// RBAC matrix: Administrator + RCDC/NDTL labs may create/update; BFDA/DRA (acl 7) is read-only.
	mpq_require_role(array(1,2), $mpAjax);
	mpq_csrf_check($mpAjax);
	// The save mode must come from the submitted form itself, not the session flag:
	// edit forms always post a regid, new forms never do. The session copy goes stale
	// when several registration tabs are open, which made new saves run as empty
	// UPDATEs (nothing stored) while still reporting success.
	$par = (isset($_REQUEST["regid"]) && $_REQUEST["regid"] != "") ? 2 : 1;
	$_SESSION['par'] = $par;
	$uid=$_SESSION['users'];

	// --- Server-side required-field validation (mirrors form0's `required` fields; the
	// Select2 dropdowns are `required` in the UI but skipped by jQuery Validate because
	// their underlying <select> is hidden, so the server is the reliable gate for them). ---
	include_once("../config/mpq_validate.php");
	$mpReg = array(
		'lab'=>'Lab','cat'=>'Test Category','dor'=>'Registration Date','site'=>'Sampling Site',
		'sid'=>'Sample ID','sam'=>'EDL / Sample','pcl'=>'Pharma Claim','for'=>'Formulation',
		'qty'=>'Quantity','batch'=>'Batch No','mfg'=>'Manufacturer','mah'=>'MAH',
		'cby'=>'Collected By','comp'=>'Composition','decp'=>'Description'
	);
	if($par==2){ $mpReg['regid']='Record'; }
	mpq_guard($mpReg, $mpAjax);
	// Dependent "Others" free-text, required only when its parent = the Others option
	// (exactly the conditions this handler uses below to read them).
	$mpOth = array();
	if(($_REQUEST['site'] ?? '')==999){ $mpOth['siteoth']='Other Site'; }
	if(($_REQUEST['sam']  ?? '')==999){ $mpOth['samoth']='Other Sample'; }
	if(($_REQUEST['pcl']  ?? '')=='Others'){ $mpOth['pcloth']='Other Pharma Claim'; }
	if(($_REQUEST['for']  ?? '')==99){ $mpOth['foroth']='Other Formulation'; }
	if(($_REQUEST['cby']  ?? '')==999){ $mpOth['cbyoth']='Other Collected By'; }
	if(!empty($mpOth)){ mpq_guard($mpOth, $mpAjax); }
	if(isset($_REQUEST['qty']) && trim($_REQUEST['qty'])!=='' && !is_numeric($_REQUEST['qty'])){ mpq_fail('Quantity must be a number.', $mpAjax); }

	$lab=mysqli_real_escape_string($connection,$_REQUEST["lab"]);
	$cat=mysqli_real_escape_string($connection,$_REQUEST["cat"]);
	$dor=mysqli_real_escape_string($connection,$_REQUEST["dor"]);
	$site=mysqli_real_escape_string($connection,$_REQUEST["site"]);
	if($site == 999 ){$siteoth=mysqli_real_escape_string($connection,$_REQUEST["siteoth"]);} else{$siteoth = "";}
	$sid=ucwords(mysqli_real_escape_string($connection,$_REQUEST["sid"]));
	$sam=mysqli_real_escape_string($connection,$_REQUEST["sam"]);
	if($sam == 999 ){$samoth=mysqli_real_escape_string($connection,$_REQUEST["samoth"]);} else{$samoth = "";}
	$pcl=mysqli_real_escape_string($connection,$_REQUEST["pcl"]);
	if($pcl == "Others"){$pcloth=mysqli_real_escape_string($connection,$_REQUEST["pcloth"]);} else{$pcloth = "";}
	$for=mysqli_real_escape_string($connection,$_REQUEST["for"]);
	if($for == 99){$foroth=mysqli_real_escape_string($connection,$_REQUEST["foroth"]);} else{$foroth = "";}
	
	$qty=mysqli_real_escape_string($connection,$_REQUEST["qty"]);
	$batch=mysqli_real_escape_string($connection,$_REQUEST["batch"]);
	$dom=mysqli_real_escape_string($connection,$_REQUEST["dom"]);if($dom == ""){$dom = "1900-01-01";}
	$doe=mysqli_real_escape_string($connection,$_REQUEST["doe"]);if($doe == ""){$doe = "1900-01-01";}
	$mfg=ucwords(mysqli_real_escape_string($connection,$_REQUEST["mfg"]));
	$mfgoth=ucwords(mysqli_real_escape_string($connection,$_REQUEST["mfgoth"]));
	$mah=ucwords(mysqli_real_escape_string($connection,$_REQUEST["mah"]));
	$mahoth=ucwords(mysqli_real_escape_string($connection,$_REQUEST["mahoth"]));
	$cby=ucwords(mysqli_real_escape_string($connection,$_REQUEST["cby"]));
	if($cby == 999 ){$cbyoth=mysqli_real_escape_string($connection,$_REQUEST["cbyoth"]);} else{$cbyoth = "";}
	$comp=mysqli_real_escape_string($connection,$_REQUEST["comp"]);
	$decp=mysqli_real_escape_string($connection,$_REQUEST["decp"]);
	$rmk=mysqli_real_escape_string($connection,$_REQUEST["rmk"]);
	$labelclaim=mysqli_real_escape_string($connection,$_REQUEST["labelclaim"] ?? "");
	
	if($par == 1){	
		list($regid)=mysqli_fetch_row(mysqli_query($connection,"SELECT MAX(registrationID)+1 FROM registrationtable"));
		$qry = "INSERT INTO registrationtable VALUES($regid,'$sid','$lab','$cat','$dor','$site','$siteoth','$sam','$samoth','$pcl','$pcloth','$for','$foroth',$qty,'$batch','$dom','$doe','$mfg','$mfgoth','$mah','$mahoth','$cby','$cbyoth','$comp','$decp','$rmk','$uid','".date('Y-m-d H:i:s')."','$labelclaim');";
		
		if($lab==1){ $pending = "Pending"; $appby = "";}	else { $pending = "Approved"; $appby = "excountry";}
		
		if(!empty($_POST['parid'])){
			foreach($_POST['parid'] as $edlid){
				$qry .= "INSERT INTO labresulttable VALUES(NULL,'$edlid','$regid',1,'1900-01-01','default','','','','','$pending','$appby','$uid','".date('Y-m-d H:i:s')."');";
			}
		}
		
		if($lab!=1){
			$qry .= "INSERT INTO samplestatustable VALUES('$regid','Accepted','$dor','','$uid','".date('Y-m-d H:i:s')."')";
		}	
	}
	else{
		$regid=mysqli_real_escape_string($connection,$_REQUEST["regid"]);
		$qry = "UPDATE registrationtable SET sampleID='$sid',labID='$lab',testCategory='$cat',registrationDate='$dor',siteID='$site',siteOther='$siteoth',edlid='$sam',edlOther='$samoth',pharmaClaim='$pcl',pharmaOther='$pcloth',formulationID='$for',formulationOther='$foroth',sampleQty=$qty,batchNo='$batch',mfgDate='$dom',expDate='$doe',manufacturer='$mfg',manufacturerOther='$mfgoth',mahID='$mah',mahOther='$mahoth',collectID='$cby',collectOther='$cbyoth',composition='$comp',description='$decp',remarks='$rmk',labelClaim='$labelclaim',entryUser='$uid',entrytimestamp='".date('Y-m-d H:i:s')."' WHERE registrationID='$regid';";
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
		// Drain every statement of the batch before closing, otherwise trailing
		// INSERTs (extra parameter rows, and the ex-country sample-status row) are
		// dropped when the connection closes mid-batch.
		while(mysqli_more_results($connection) && mysqli_next_result($connection)){;}
		mysqli_close($commondb);
		mysqli_close($connection);

		if($mpAjax){ header('Content-Type: application/json'); echo json_encode(array('status'=>'success','message'=>'Report Saved Successfully!!','isnew'=>($par==1),'regid'=>$regid)); exit; }

		echo("<input type='hidden' name='lnk1' id='lnk1' value='manager.php'/>");
		if($par == 1){	
			echo("<input type='hidden' name='lnk2' id='lnk2' value='registration.php?par=$par'/>");	
		}
		else{
			echo("<input type='hidden' name='lnk2' id='lnk2' value='registration.php?par=$par&rid=$regid'/>");	
		}	
				
?>
	<script>
		$(function() {
			var lnk1 = $('#lnk1').val();
			Swal.fire({
				icon: 'success',
				confirmButtonText: 'Close',
				text: 'Report Saved Successfully!!',
				showCloseButton: true
			})
			.then(function (result) { window.location = lnk1; })
		});
	</script>		
<?php }	else{
	if($mpAjax){ header('Content-Type: application/json'); echo json_encode(array('status'=>'error','message'=>'Failed to Save Report!! '.mysqli_error($connection))); exit; }
	echo mysqli_error($connection);?>
	<script>
		$(function() {
			var lnk2 = $('#lnk2').val();
			Swal.fire({
				icon: 'error',
				confirmButtonText: 'Close',
				text: 'Failed to Save Report!!',
				showCloseButton: true
			})
			.then(function (result) { window.location = lnk2; })
		});
	</script>
<?php } ?>
