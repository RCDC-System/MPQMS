<?php
	include_once("../config/auth_ndtlis.php");
	include_once("../config/db_config.php");
	$mpAjax = !empty($_REQUEST['ajax']);
	if(!$mpAjax){ include_once("../includes/css-jquery.php"); }   // AJAX responses must be pure JSON

	include_once("../config/mpq_validate.php");
	// RBAC: only Administrator + Lab may write; BFDA/DRA (acl 7) is read-only
	mpq_require_role(array(1,2), $mpAjax);
	mpq_csrf_check($mpAjax);

	// Determine mode from the form itself (never from the stale session flag)
	$par = (isset($_REQUEST["regid"]) && $_REQUEST["regid"] != "") ? 2 : 1;
	$_SESSION['par'] = $par;
	$uid = $_SESSION['users'];

	// --- Server-side required-field validation ---
	$mpReg = array(
		'lab'=>'Lab','cat'=>'Test Category','dor'=>'Registration Date','site'=>'Sampling Site',
		'sid'=>'Sample ID','sam'=>'EDL / Sample','pcl'=>'Pharma Claim','for'=>'Formulation',
		'qty'=>'Quantity','batch'=>'Batch No','mfg'=>'Manufacturer','mah'=>'MAH',
		'cby'=>'Collected By','comp'=>'Composition','decp'=>'Description'
	);
	if($par==2){ $mpReg['regid']='Record'; }
	mpq_guard($mpReg, $mpAjax);

	// Dependent “Others” fields
	$mpOth = array();
	if(($_REQUEST['site'] ?? '')==999){ $mpOth['siteoth']='Other Site'; }
	if(($_REQUEST['sam']  ?? '')==999){ $mpOth['samoth']='Other Sample'; }
	if(($_REQUEST['pcl']  ?? '')=='Others'){ $mpOth['pcloth']='Other Pharma Claim'; }
	if(($_REQUEST['for']  ?? '')==99){ $mpOth['foroth']='Other Formulation'; }
	if(($_REQUEST['cby']  ?? '')==999){ $mpOth['cbyoth']='Other Collected By'; }
	if(!empty($mpOth)){ mpq_guard($mpOth, $mpAjax); }
	if(isset($_REQUEST['qty']) && trim($_REQUEST['qty'])!=='' && !is_numeric($_REQUEST['qty'])){
		mpq_fail('Quantity must be a number.', $mpAjax);
	}

	// --- Sanitize ---
	$lab      = mysqli_real_escape_string($connection, $_REQUEST["lab"]);
	$cat      = mysqli_real_escape_string($connection, $_REQUEST["cat"]);
	$dor      = mysqli_real_escape_string($connection, $_REQUEST["dor"]);
	$site     = mysqli_real_escape_string($connection, $_REQUEST["site"]);
	$siteoth  = ($site == 999) ? mysqli_real_escape_string($connection, $_REQUEST["siteoth"]) : "";
	$sid      = ucwords(mysqli_real_escape_string($connection, $_REQUEST["sid"]));
	$sam      = mysqli_real_escape_string($connection, $_REQUEST["sam"]);
	$samoth   = ($sam == 999) ? mysqli_real_escape_string($connection, $_REQUEST["samoth"]) : "";
	$pcl      = mysqli_real_escape_string($connection, $_REQUEST["pcl"]);
	$pcloth   = ($pcl == "Others") ? mysqli_real_escape_string($connection, $_REQUEST["pcloth"]) : "";
	$for      = mysqli_real_escape_string($connection, $_REQUEST["for"]);
	$foroth   = ($for == 99) ? mysqli_real_escape_string($connection, $_REQUEST["foroth"]) : "";
	$qty      = mysqli_real_escape_string($connection, $_REQUEST["qty"]);
	$batch    = mysqli_real_escape_string($connection, $_REQUEST["batch"]);
	$dom      = mysqli_real_escape_string($connection, $_REQUEST["dom"]); if($dom == "") $dom = "1900-01-01";
	$doe      = mysqli_real_escape_string($connection, $_REQUEST["doe"]); if($doe == "") $doe = "1900-01-01";
	$mfg      = ucwords(mysqli_real_escape_string($connection, $_REQUEST["mfg"]));
	$mfgoth   = ucwords(mysqli_real_escape_string($connection, $_REQUEST["mfgoth"]));
	$mah      = ucwords(mysqli_real_escape_string($connection, $_REQUEST["mah"]));
	$mahoth   = ucwords(mysqli_real_escape_string($connection, $_REQUEST["mahoth"]));
	$cby      = ucwords(mysqli_real_escape_string($connection, $_REQUEST["cby"]));
	$cbyoth   = ($cby == 999) ? mysqli_real_escape_string($connection, $_REQUEST["cbyoth"]) : "";
	$comp     = mysqli_real_escape_string($connection, $_REQUEST["comp"]);
	$decp     = mysqli_real_escape_string($connection, $_REQUEST["decp"]);
	$rmk      = mysqli_real_escape_string($connection, $_REQUEST["rmk"]);
	$labelclaim = mysqli_real_escape_string($connection, $_REQUEST["labelclaim"] ?? "");

	$now = date('Y-m-d H:i:s');
	$qry = "";

	if($par == 1){   // ===== NEW RECORD =====

		// FIX 1: never let MAX() return NULL
		list($regid) = mysqli_fetch_row(mysqli_query($connection,
			"SELECT COALESCE(MAX(registrationID),0)+1 FROM registrationtable"));

		// Explicit column list – safe against future column additions
		$qry = "INSERT INTO registrationtable
			(registrationID, sampleID, labID, testCategory, registrationDate,
			 siteID, siteOther, edlID, edlOther, pharmaClaim, pharmaOther,
			 formulationID, formulationOther, sampleQty, batchNo, mfgDate, expDate,
			 manufacturer, manufacturerOther, mahID, mahOther, collectID, collectOther,
			 composition, description, remarks, entryUser, entrytimestamp, labelClaim)
			VALUES
			($regid, '$sid', '$lab', '$cat', '$dor',
			 '$site', '$siteoth', '$sam', '$samoth', '$pcl', '$pcloth',
			 '$for', '$foroth', $qty, '$batch', '$dom', '$doe',
			 '$mfg', '$mfgoth', '$mah', '$mahoth', '$cby', '$cbyoth',
			 '$comp', '$decp', '$rmk', '$uid', '$now', '$labelclaim');";

		$pending = ($lab == 1) ? "Pending" : "Approved";
		$appby   = ($lab == 1) ? "" : "excountry";

		// FIX 2: named columns + leave signature columns at their DEFAULT (NULL)
		if(!empty($_POST['parid'])){
			foreach($_POST['parid'] as $edlid){
				$edlid = mysqli_real_escape_string($connection, $edlid);
				$qry .= "INSERT INTO labresulttable
					(parameterID, registrationID, repetition, testDate, testedBy,
					 observation, standard, result, remarks, approval, approvedBy,
					 entryUser, entrytimestamp)
					VALUES
					('$edlid', '$regid', 1, '1900-01-01', 'default',
					 '', '', '', '', '$pending', '$appby',
					 '$uid', '$now');";
			}
		}

		if($lab != 1){
			$qry .= "INSERT INTO samplestatustable
				(registrationID, status, receiveDate, remarks, entryUser, entrytimestamp)
				VALUES
				('$regid', 'Accepted', '$dor', '', '$uid', '$now');";
		}

	} else {   // ===== UPDATE EXISTING RECORD =====

		$regid = mysqli_real_escape_string($connection, $_REQUEST["regid"]);
		$qry = "UPDATE registrationtable SET
			sampleID='$sid', labID='$lab', testCategory='$cat', registrationDate='$dor',
			siteID='$site', siteOther='$siteoth', edlID='$sam', edlOther='$samoth',
			pharmaClaim='$pcl', pharmaOther='$pcloth', formulationID='$for', formulationOther='$foroth',
			sampleQty=$qty, batchNo='$batch', mfgDate='$dom', expDate='$doe',
			manufacturer='$mfg', manufacturerOther='$mfgoth', mahID='$mah', mahOther='$mahoth',
			collectID='$cby', collectOther='$cbyoth', composition='$comp', description='$decp',
			remarks='$rmk', labelClaim='$labelclaim',
			entryUser='$uid', entrytimestamp='$now'
			WHERE registrationID='$regid';";
	}

	// Atomic multi-statement execution
	$mpOk  = false;
	$mpErr = '';
	mysqli_begin_transaction($connection);
	try {
		if(!mysqli_multi_query($connection, $qry)){
			throw new Exception(mysqli_error($connection));
		}
		// drain all result sets
		while(mysqli_more_results($connection) && mysqli_next_result($connection)){ /* empty */ }
		mysqli_commit($connection);
		$mpOk = true;
	} catch(Throwable $e){
		mysqli_rollback($connection);
		$mpErr = $e->getMessage();
		if($mpErr === '') $mpErr = mysqli_error($connection);
	}

	if($mpOk){
		// final drain (safety)
		while(mysqli_more_results($connection) && mysqli_next_result($connection)){ /* empty */ }
		mysqli_close($commondb);
		mysqli_close($connection);

		if($mpAjax){
			header('Content-Type: application/json');
			echo json_encode(array(
				'status'  => 'success',
				'message' => 'Report Saved Successfully!!',
				'isnew'   => ($par==1),
				'regid'   => $regid
			));
			exit;
		}

		echo "<input type='hidden' name='lnk1' id='lnk1' value='manager.php'/>";
		if($par == 1){
			echo "<input type='hidden' name='lnk2' id='lnk2' value='registration.php?par=$par'/>";
		} else {
			echo "<input type='hidden' name='lnk2' id='lnk2' value='registration.php?par=$par&rid=$regid'/>";
		}
?>
	<script>
		$(function() {
			Swal.fire({
				icon: 'success',
				confirmButtonText: 'Close',
				text: 'Report Saved Successfully!!',
				showCloseButton: true
			}).then(function(){ window.location = $('#lnk1').val(); });
		});
	</script>
<?php
	} else {
		if($mpAjax){
			header('Content-Type: application/json');
			echo json_encode(array(
				'status'  => 'error',
				'message' => 'Failed to Save Report!! ' . $mpErr
			));
			exit;
		}
		// non-AJAX fallback
		echo $mpErr;
?>
	<script>
		$(function() {
			Swal.fire({
				icon: 'error',
				confirmButtonText: 'Close',
				text: 'Failed to Save Report!!',
				showCloseButton: true
			}).then(function(){ window.location = 'manager.php'; });
		});
	</script>
<?php } ?>