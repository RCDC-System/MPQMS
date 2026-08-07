<?php
	header('Content-Type: text/csv');
	include_once("../config/auth_ndtlis.php");
	if(!($_SESSION['acl']==1 || ($_SESSION['acl']==2 && $_SESSION["usercat"]==18))){ header("Location: ../dashboard/dashboard.php"); exit; }
	include_once("../config/db_config.php");

	// Validate mandatory filters BEFORE building the query. Without this, a missing "acp"
	// leaves $qry1 undefined and a broken query error gets streamed as a .csv download.
	// Nothing has been output yet, so we can override the csv header with an HTML message.
	$mpMissing = array();
	if(!isset($_POST['acp']) || $_POST['acp'] === ''){ $mpMissing[] = 'Sample Acceptance'; }
	if(empty($_POST['site'])){  $mpMissing[] = 'Sampling Sites'; }
	if(empty($_POST['dcat'])){  $mpMissing[] = 'Drug Categories'; }
	if(empty($_POST['year'])){  $mpMissing[] = 'Year'; }
	if(empty($_POST['month'])){ $mpMissing[] = 'Month'; }
	if(!empty($mpMissing)){
		header('Content-Type: text/html; charset=utf-8');
		echo '<!doctype html><meta charset="utf-8"><title>Export</title><style>body{font-family:"Segoe UI",Arial,sans-serif;background:#f1f5f9;color:#334155;margin:0}.box{max-width:520px;margin:60px auto;background:#fff;border-radius:12px;box-shadow:0 10px 30px rgba(2,6,23,.12);padding:26px 30px}.box h2{color:#dc3545;margin:0 0 12px;font-size:1.12rem}.box ul{margin:6px 0 20px 18px}a{display:inline-block;background:#007bff;color:#fff;padding:10px 22px;border-radius:8px;text-decoration:none;font-weight:600}</style>';
		echo '<div class="box"><h2>&#9888; Please select the required filters before exporting.</h2><p>The following filter'.(count($mpMissing)>1?'s are':' is').' required:</p><ul>';
		foreach($mpMissing as $m){ echo '<li>'.htmlspecialchars($m).'</li>'; }
		echo '</ul><a href="javascript:history.back()">&#8592; Back to Filters</a></div>';
		exit;
	}

	if(isset($_POST["acp"])) {
		$acp = $_POST["acp"]; 
		if($acp == "Accepted"){
			$qry1 = "SELECT DISTINCT rt.registrationID,sampleID,testCategory,registrationDate,siteID,siteOther,rt.edlID,edlOther,pharmaClaim,pharmaOther,formulationID,formulationOther,sampleQty,batchNo,mfgDate,expDate,mfg.name,rt.manufacturerOther,collectID,collectOther,st.status,ft.result FROM registrationtable rt,samplestatustable st,labresulttable lt,finalresulttable ft,msedlcategorymaptable ect, msmanufacturertable mfg WHERE rt.registrationID=st.registrationID AND rt.registrationID=lt.registrationID AND rt.registrationID=ft.registrationID AND rt.edlID=ect.edlID AND rt.manufacturer=mfg.id AND st.status='Accepted'";
		}
		else{
			$qry1 = "SELECT DISTINCT rt.registrationID,sampleID,testCategory,registrationDate,siteID,siteOther,rt.edlID,edlOther,pharmaClaim,pharmaOther,formulationID,formulationOther,sampleQty,batchNo,mfgDate,expDate,mfg.name,rt.manufacturerOther,collectID,collectOther FROM registrationtable rt, samplestatustable st, msedlcategorymaptable ect, msmanufacturertable mfg WHERE rt.registrationID=st.registrationID AND rt.edlID=ect.edlID AND rt.manufacturer=mfg.id AND st.status='Rejected'";
		}
	}

	if(isset($_POST["site"])) { 
		$site = $_POST["site"]; 
		$str = "";
		for($i=0;$i<count($site);$i++){ $str .= "'$site[$i]',"; }
		$str = substr($str,0,-1);
		$qry1 .= " AND siteID IN($str)";
	}

	if(isset($_POST["cat"])) { 
		$cat = $_POST["cat"]; 
		$str = "";
		for($i=0;$i<count($cat);$i++){ $str .= "'$cat[$i]',"; }
		$str = substr($str,0,-1);
		$qry1 .= " AND testCategory IN($str)";
	}
	
	if(isset($_POST["year"])) { 
		$year = $_POST["year"]; 
		$str = "";
		for($i=0;$i<count($year);$i++){ $str .= $year[$i].","; }
		$str = substr($str,0,-1);
		$qry1 .= " AND YEAR(registrationDate) IN($str)";

	}
	if(isset($_POST["month"])) { 
		$month = $_POST["month"]; 
		$str = "";
		for($i=0;$i<count($month);$i++){ $str .= $month[$i].","; }
		$str = substr($str,0,-1);
		$qry1 .= " AND MONTH(registrationDate) IN($str)";
	}

	if(isset($_POST["dcat"])) { 
		$dcat = $_POST["dcat"]; 
		$str = "";
		for($i=0;$i<count($dcat);$i++){ $str .= "'$dcat[$i]',"; }
		$str = substr($str,0,-1);
		$qry1 .= " AND  categoryID IN($str)";

	}
	
	$delimiter = ",";
    $filename = "raw_" . date('Y-m-d') . ".csv";
    $file = fopen('php://memory', 'w');

	if($acp == "Accepted"){
		if(isset($_POST["rslt"])) { 
			$rslt = $_POST["rslt"]; 
			$str = "";
			for($i=0;$i<count($rslt);$i++){ $str .= "'$rslt[$i]',"; }
			$str = substr($str,0,-1);
			$qry1 .= " AND lt.result IN($str)";
		}

		$pararr = array();
		if(isset($_POST["parid"])) { 
			$parid = $_POST["parid"]; 
			for($i=0;$i<count($parid);$i++){ 
				list($par) = mysqli_fetch_row(mysqli_query($connection,"SELECT parameter FROM mstestparametertable WHERE id='$parid[$i]'"));
				$pararr[] .= $par;
			}
		}
		 $fields = array('TestCategory', 'RegistrationDate', 'Dzongkhag', 'Site', 'SiteOther', 'SampleID','Sample','SampleOther','Pharma','PharmaOther','Formu', 'FormuOther', 'Qty', 'Batch', 'MgfDate', 'ExpDate', 'Mfg', 'MfgOth', 'Dzongkhag', 'Collect', 'CollectOther', 'Status', 'CommDate', 'CompDate', 'Result');
   		$colheader = array_merge($fields,$pararr);
	}
	else{
		$colheader = array('TestCategory', 'RegistrationDate', 'Dzongkhag', 'Site', 'SiteOther', 'SampleID','Sample','SampleOther','Pharma','PharmaOther','Formu', 'FormuOther', 'Qty', 'Batch', 'MgfDate', 'ExpDate', 'Mfg', 'MfgOth', 'Dzongkhag', 'Collect', 'CollectOther', 'Status');
	}
	
	$qry1 .= " ORDER BY registrationDate DESC;";
	$runqry1=mysqli_query($connection,$qry1);

   	fputcsv($file, $colheader, $delimiter);
   	if($acp == "Accepted"){
		while(list($rid,$sid,$cat,$dor,$siteid,$siteoth,$edlid,$edloth,$pcl,$pcloth,$forid,$foroth,$qty,$bno,$dom,$doe,$mfg,$mfgoth,$cbyid,$cbyoth,$sts,$fnlrslt) = mysqli_fetch_row($runqry1)){
			
			list($site,$dz1) = mysqli_fetch_row(mysqli_query($commondb,"SELECT ct.center_name,dt.dzongkhag_name FROM ms_dzongkhag_table dt,ms_health_center_table ct WHERE ct.dzongkhag_code=dt.dzongkhag_code AND ct.center_id='".$siteid."'"));
			list($cby,$dz2) = mysqli_fetch_row(mysqli_query($commondb,"SELECT ct.center_name,dt.dzongkhag_name FROM ms_dzongkhag_table dt,ms_health_center_table ct WHERE ct.dzongkhag_code=dt.dzongkhag_code AND ct.center_id='".$cbyid."'"));
			list($edl) = mysqli_fetch_row(mysqli_query($connection,"SELECT edl FROM msedltable WHERE id='".$edlid."'"));
			list($for) = mysqli_fetch_row(mysqli_query($connection,"SELECT formulation FROM msformulationtable WHERE id='".$forid."'"));
			list($commdt,$compdt)=mysqli_fetch_row(mysqli_query($connection,"SELECT MIN(testDate),MAX(testDate) FROM labresulttable WHERE registrationID='$rid'")); 

			$data = $rsltarr = $dataarr = array();

			for($i=0;$i<count($parid);$i++){ 
				list($rslt) = mysqli_fetch_row(mysqli_query($connection,"SELECT result FROM labresulttable WHERE registrationID='$rid' AND parameterID='$parid[$i]'"));
				$rsltarr[] = $rslt;
			}	
		   	$data = array($cat,$dor,$dz1,$site,$siteoth,$sid,$edl,$edloth,$pcl,$pcloth,$for,$foroth,$qty,$bno,$dom,$doe,$mfg,$mfgoth,$dz2,$cby,$cbyoth,$sts,$commdt,$compdt,$fnlrslt);
		   	$dataarr = array_merge($data,$rsltarr);
			fputcsv($file, $dataarr, $delimiter);			
		}	
	}
	else{
		while(list($rid,$sid,$cat,$dor,$siteid,$siteoth,$edlid,$edloth,$pcl,$pcloth,$forid,$foroth,$qty,$bno,$dom,$doe,$mfg,$mfgoth,$cbyid,$cbyoth,$sts) = mysqli_fetch_row($runqry1)){
			
			list($site,$dz1) = mysqli_fetch_row(mysqli_query($commondb,"SELECT ct.center_name,dt.dzongkhag_name FROM ms_dzongkhag_table dt,ms_health_center_table ct WHERE ct.dzongkhag_code=dt.dzongkhag_code AND ct.center_id='".$siteid."'"));
			list($cby,$dz2) = mysqli_fetch_row(mysqli_query($commondb,"SELECT ct.center_name,dt.dzongkhag_name FROM ms_dzongkhag_table dt,ms_health_center_table ct WHERE ct.dzongkhag_code=dt.dzongkhag_code AND ct.center_id='".$cbyid."'"));
			list($edl) = mysqli_fetch_row(mysqli_query($connection,"SELECT edl FROM msedltable WHERE id='".$edlid."'"));
			list($for) = mysqli_fetch_row(mysqli_query($connection,"SELECT formulation FROM msformulationtable WHERE id='".$forid."'"));
		   	$data = array($cat,$dor,$dz1,$site,$siteoth,$sid,$edl,$edloth,$pcl,$pcloth,$for,$foroth,$qty,$bno,$dom,$doe,$mfg,$mfgoth,$dz2,$cby,$cbyoth,$sts);
			fputcsv($file, $data, $delimiter);			
		}	
	}	

    fseek($file, 0);
    header('Content-Disposition: attachment; filename="' . $filename . '";');
    fpassthru($file);
	exit;
?>



