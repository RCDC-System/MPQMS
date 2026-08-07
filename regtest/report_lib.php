<?php
/*
 * Shared MPQMS Analytical Report generator.
 * Used by pdf_report.php (download) and by the approval flow (archive a read-only PDF snapshot).
 * Business content is unchanged from the original report; this only centralises generation and
 * adds the Label Claim Amount, the one-year retention note, and per-user e-signatures.
 */

if(!function_exists('mpqms_docroot')){
	function mpqms_docroot(){
		$d = $_SERVER["DOCUMENT_ROOT"] ?? '';
		if($d === '' || !is_dir($d.'/MPQMS')){ $d = 'C:/xampp/htdocs'; }
		return rtrim(str_replace('\\','/',$d), '/');
	}
}

if(!function_exists('mpqms_signature_block')){
	// Renders, per distinct user in the given role, an e-signature image (if one exists at
	// dist/signatures/<username>.(png|jpg|jpeg)) above the user's name; falls back to the name only.
	function mpqms_signature_block($commondb, $regid, $roleCol){
		$sigDir = mpqms_docroot().'/MPQMS/dist/signatures/';
		$regid = intval($regid);
		$q = mysqli_query($commondb, "SELECT DISTINCT ut.username, ut.fullname FROM ndtlisdb.labresulttable rt, user_profile_table ut WHERE rt.$roleCol=ut.username AND rt.registrationID='$regid' ORDER BY ut.fullname ASC");
		$cells = array();
		while(list($uname,$fname)=mysqli_fetch_row($q)){
			$img = '';
			foreach(array('png','jpg','jpeg') as $ext){
				$path = $sigDir.$uname.'.'.$ext;
				if(is_file($path)){ $img = '<img src="'.$path.'" style="height:36px;"><br>'; break; }
			}
			$cells[] = '<span style="display:inline-block; text-align:center; margin:0 18px 6px 0;">'.$img.'<span style="border-top:0.5px solid #000; padding-top:1px; font-size:11px;">'.htmlspecialchars($fname).'</span></span>';
		}
		return $cells ? implode(' ', $cells) : '&nbsp;';
	}
}

if(!function_exists('mpqms_render_report')){
	// $dest: 'D' = download to browser, 'F' = write to $filepath, 'I' = inline to browser.
	function mpqms_render_report($regid, $connection, $commondb, $dest='D', $filepath=null){
		$regid = intval($regid);
		$html = '
	<style>
	table { border-collapse: collapse; }
	table.layout { border: .5px solid black; border-collapse: collapse; }
	td { padding: 3px; font-size:11px; border: .5px solid black; vertical-align: middle; text-align: left; }
	</style>';

		list($sid,$edlid,$edloth,$pcl,$pcloth,$qty,$bno,$mfgid,$mfgoth,$dom,$doe,$cbyid,$cbyoth,$comp,$desp,$labelclaim) = mysqli_fetch_row(mysqli_query($connection,"SELECT sampleID,edlID,edlOther,pharmaClaim,pharmaOther,sampleQty,batchNo,manufacturer,manufacturerOther,mfgDate,expDate,collectID,collectOther,composition,description,labelClaim FROM registrationtable WHERE registrationID='$regid'"));
		list($edl) = mysqli_fetch_row(mysqli_query($connection,"SELECT edl FROM msedltable WHERE id='".$edlid."'"));
		if($edlid == 999){	$edl = $edloth;}
		if($pcl == "Others"){	$pcl = $pcloth;}
		list($cby) = mysqli_fetch_row(mysqli_query($commondb,"SELECT center_name FROM ms_health_center_table WHERE center_id='".$cbyid."'"));
		if($cby == 999){	$cby = $cbyoth;}
		list($mfg) = mysqli_fetch_row(mysqli_query($connection,"SELECT name FROM msmanufacturertable WHERE id='".$mfgid."'"));
		if($mfgid == 999){	$mfg = $mfgoth;}
		list($commdt,$compdt)=mysqli_fetch_row(mysqli_query($connection,"SELECT MIN(testDate),MAX(testDate) FROM labresulttable WHERE registrationID='$regid'"));

		$sampleStatusResult = mysqli_query($connection,"SELECT status, receiveDate, remarks FROM samplestatustable WHERE registrationID='$regid'");
		if(mysqli_num_rows($sampleStatusResult) > 0) {
			list($sampleStatus, $receiveDate, $statusRemarks) = mysqli_fetch_row($sampleStatusResult);
		} else {
			$sampleStatus = "Not Recorded"; $receiveDate = "-"; $statusRemarks = "";
		}

		$html .= '
		<div style="text-align:center; font-size:14px;"><b>ANALYTICAL REPORT</b></div><br>
		<div style="text-align:right; font-size:11px;">Report Date:'.date("Y-m-d").'</div><br>
		<table class="layout" width="100%" >
			<tr>
				<td><strong>Sample ID</strong></td><td>'.$sid.'</td>
				<td><strong>Name of Sample</strong></td><td>'.$edl.'</td>
			</tr>
			<tr>
				<td><strong>Pharma. Claim :</strong></td><td>'.$pcl.'</td>
				<td><strong>Batch Number :</strong></td><td>'.$bno.'</td>
			</tr>
			<tr>
				<td><strong>Label Claim Amount :</strong></td><td colspan=3>'.htmlspecialchars($labelclaim ?? "").'</td>
			</tr>
			<tr>
				<td><strong>Manufacturer</strong></td><td colspan=3>'.$mfg.'</td>
			</tr>
			<tr>
				<td><strong>Manufacturing Date</strong></td><td>'.$dom.'</td>
				<td><strong>Expiry Date</strong></td><td>'.$doe.'</td>
			</tr>
			<tr>
				<td><strong>Test Commencement Date</strong></td><td>'.$commdt.'</td>
				<td><strong>Test Completion Date</strong></td><td>'.$compdt.'</td>
			</tr>
			<tr>
				<td><strong>Sample Quantity</strong></td><td>'.$qty.'</td></tr>
				<td><strong>Sample Collected By</strong></td><td>'.$cby.'</td>
			</tr>
			<tr>
				<td><strong>Sample Acceptance</strong></td><td>'.$sampleStatus.'</td>
				<td><strong>Receive Date</strong></td><td>'.$receiveDate.'</td>
			</tr>
			<tr>
				<td><strong>Sample Description</strong></td><td>'.$desp.'</td>
				<td><strong>Composition</strong></td><td>'.$comp.'</td>
			</tr>
		</table><br>
		<table class="layout" width="100%" >
			<tr>
				<td style="text-align:center;font-weight: bold;">Test</td><td style="text-align:center;font-weight: bold;">Observation</td><td style="text-align:center;font-weight: bold;">Standard</td><td style="text-align:center;font-weight: bold;">Result</td>
			</tr>';

		$qry=mysqli_query($connection,"SELECT parameter,unit, observation,standard,result FROM mstestparametertable pt,labresulttable rt WHERE pt.id=rt.parameterID AND rt.registrationID='$regid' AND approval='Approved' ORDER BY ranking ASC");
		while(list($par,$unt,$obs,$std,$rslt)=mysqli_fetch_row($qry)){
			$html .= '<tr><td>'.$par.'('.$unt.')</td><td>'.$obs.'</td><td>'.$std.'</td><td>'.$rslt.'</td></tr>';
		}

		list($frslt,$frmks) = mysqli_fetch_row(mysqli_query($connection,"SELECT result,remarks FROM finalresulttable WHERE registrationID='$regid'"));
		$sigTested   = mpqms_signature_block($commondb, $regid, 'testedBy');
		$sigApproved = mpqms_signature_block($commondb, $regid, 'approvedBy');

		$html .= '
		</table><br>
		<table class="layout" width="100%" >
			<tr>
				<td><b>Final Result</b></td><td><i><b>'.$frslt.'</b></i></td>
			</tr>
			<tr>
				<td><b>Remarks</b></td><td>'.$frmks.'</td>
			</tr>
		</table><br><br>
		<div style="text-align:center;font-weight: bold;">*** END OF REPORT ***</div><br>

		<div style="font-family:arial;font-size:11px;">
		<table width="100%" border="0" cellpadding="3">
			<tr>
				<td width="30%" style="vertical-align:bottom;"><b>Analyzed By</b></td>
				<td width="70%">'.$sigTested.'</td>
			</tr>
			<tr>
				<td width="30%" style="vertical-align:bottom;"><b>Verified &amp; Approved By</b></td>
				<td width="70%">'.$sigApproved.'</td>
			</tr>
		</table>
		</div>
		<br>
		<div style="text-align:left;font-family:arial;font-size:11px;">
			<i>Note:</i>
			<ol>
				<li><i>The results apply to the samples as received and the results listed refer only to the tested samples and applicable parameters.</i></li>
				<li><i>The report shall not be reproduced wholly or in parts without prior approval from the Laboratory.</i></li>
				<li><i>All samples which are being submitted for the laboratory testing shall be retained for a period of one year prior to their disposal.</i></li>
				<li><i>This electronically generated report shall not be used to reject any samples or in the court of law.</i></li>
			</ol>
		</div>
		';

		require_once(mpqms_docroot()."/MPQMS/mpdf/vendor/autoload.php");
		$mpdf=new \Mpdf\Mpdf(array(
			'mode' => 'utf-8', 'format' => 'A4', 'default_font_size' => 11, 'default_font' => 'arial',
			'margin_left' => 20, 'margin_right' => 20, 'margin_top' => 40, 'margin_bottom' => 20,
			'margin_header' => 5, 'margin_footer' => 5, 'orientation' => 'P',
		));
		$mpdf->mirrorMargins = 1;
		$footer = array('C' => array(
			'content' => '- {PAGENO} - | Medical Product Quality Monitoring System | EPABX: +975-2-3505-77/78 | www.rcdc.gov.bt',
			'font-size' => 8, 'font-style' => '', 'font-family' => 'arial', 'color'=>'#333333'));
		$mpdf->SetTitle('Laboratory Test Result');
		$mpdf->SetHTMLHeader('<img src="'.mpqms_docroot().'/MPQMS/dist/img/header.jpeg"/>','E');
		$mpdf->SetHTMLHeader('<img src="'.mpqms_docroot().'/MPQMS/dist/img/header.jpeg"/>','O');
		$mpdf->SetFooter($footer,'O');
		$mpdf->SetFooter($footer,'E');
		$mpdf->SetDisplayMode('fullpage');
		$mpdf->WriteHTML($html);

		if($dest === 'F' && $filepath){ $mpdf->Output($filepath, 'F'); }
		else if($dest === 'I'){ $mpdf->Output('Report_'.$regid.'.pdf', 'I'); }
		else { $mpdf->Output('Reports.pdf', 'D'); }
	}
}
?>
