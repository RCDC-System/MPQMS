<!-- Auth -->
<?php include_once("../config/auth_ndtlis.php");  ?>
<?php if(!($_SESSION['acl']==1 || ($_SESSION['acl']==2 && $_SESSION["usercat"]==18) || $_SESSION['acl']==7)){ header("Location: manager.php"); exit; } ?>
<?php
	include_once("../config/db_config.php");
	$regid=$_GET["rid"];
	list($sid,$labid,$cat,$dor,$siteid,$siteoth,$edlid,$edloth,$pcl,$pcloth,$forid,$foroth,$qty,$bno,$dom,$doe,$mfgid,$mfgoth,$mahid,$mahoth,$cbyid,$cbyoth,$comp,$desp,$rmk,$labelclaim) = mysqli_fetch_row(mysqli_query($connection,"SELECT sampleID,labID,testCategory,registrationDate,siteID,siteOther,edlID,edlOther,pharmaClaim,pharmaOther,formulationID,formulationOther,sampleQty,batchNo,mfgDate,expDate,manufacturer,manufacturerOther,mahID,mahOther,collectID,collectOther,composition,description,remarks,labelClaim FROM registrationtable WHERE registrationID='".$regid."'"));
	if($dom == "1900-01-01") {$dom = "";} 
	if($doe == "1900-01-01") {$doe = "";}
	list($site,$dname) = mysqli_fetch_row(mysqli_query($commondb,"SELECT ct.center_name,dt.dzongkhag_name FROM ms_dzongkhag_table dt,ms_health_center_table ct WHERE ct.dzongkhag_code=dt.dzongkhag_code AND ct.center_id='".$siteid."'"));
	if($siteid == 999){	$site = "$site($siteoth)";}
	list($cby,$cdname) = mysqli_fetch_row(mysqli_query($commondb,"SELECT ct.center_name,dt.dzongkhag_name FROM ms_dzongkhag_table dt,ms_health_center_table ct WHERE ct.dzongkhag_code=dt.dzongkhag_code AND ct.center_id='".$cbyid."'"));
	if($cbyid == 999){	$cby = "$cby($cbyoth)";}
	list($edl) = mysqli_fetch_row(mysqli_query($connection,"SELECT edl FROM msedltable WHERE id='".$edlid."'"));
	list($for) = mysqli_fetch_row(mysqli_query($connection,"SELECT formulation FROM msformulationtable WHERE id='".$forid."'"));
	list($lab,$inex) = mysqli_fetch_row(mysqli_query($connection,"SELECT name,inexcountry FROM msappellatelabtable WHERE id='".$labid."'"));
	list($mfg) = mysqli_fetch_row(mysqli_query($connection,"SELECT name FROM msmanufacturertable WHERE id='".$mfgid."'"));
	list($mah) = mysqli_fetch_row(mysqli_query($connection,"SELECT name FROM msmahtable WHERE id='".$mahid."'"));

	list($sts,$stsrmk) = mysqli_fetch_row(mysqli_query($connection,"SELECT status,remarks FROM samplestatustable WHERE registrationID='$regid'"));
	list($frslt,$frmks) = mysqli_fetch_row(mysqli_query($connection,"SELECT result, remarks FROM finalresulttable WHERE registrationID='$regid'"));

	// UI helper (presentation only): a value is "present" when it is not NULL and not blank
	// after trimming. Optional fields are rendered only when present, so blank/NULL optional
	// fields are omitted and the grid reflows to remove empty cells. Mandatory fields (the
	// ones marked required on the registration form) are always shown. No data is altered.
	if(!function_exists('mpv_has')){ function mpv_has($v){ return trim((string)($v ?? '')) !== ''; } }
?>
<?php include_once("../includes/header.php"); ?>
	<!-- CSS -->
	<?php include_once("../includes/css-jquery.php"); ?>
	<body class="hold-transition sidebar-mini layout-fixed">
		<div class="wrapper">
			<!-- Top Navbar -->
			<?php include_once("../includes/top_navigation.php"); ?>
			<!-- Main Sidebar Container -->
			<?php include_once("../includes/main_navigation.php"); ?>
			<div class="content-wrapper">
				<div class="content-header">
				  <div class="container-fluid">
					<div class="row mb-2">
					  <div class="col-sm-6">
						<h1 class="m-0">View Registration & Result</h1>
					  </div>
					  <div class="col-sm-6">
						<ol class="breadcrumb float-sm-right">
						  <li class="breadcrumb-item"><a href="../regtest/manager.php">Manager</a></li>
						  <li class="breadcrumb-item active">View</li>
						</ol>
					  </div>
					</div>
				  </div>
				</div>
				
				<section class="content">
					<div class="container-fluid">
						<div class="mp-reg-body">

							<div class="mp-reg-section">
								<div class="mp-reg-title"><i class="fas fa-flask"></i> Sample Registration</div>
								<div class="row">
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">In / Ex-country</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($inex ?? ''));?>" readonly>
						</div>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Appellate Laboratory</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($lab ?? ''));?>" readonly>
						</div>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Test Category</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($cat ?? ''));?>" readonly>
						</div>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Registration Date</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($dor ?? ''));?>" readonly>
						</div>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Sampling District</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($dname ?? ''));?>" readonly>
						</div>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Sampling Site</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($site ?? ''));?>" readonly>
						</div>
						<?php if(mpv_has($siteoth)): ?>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Sampling Site (Others)</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($siteoth ?? ''));?>" readonly>
						</div>
						<?php endif; ?>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Sample ID</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($sid ?? ''));?>" readonly>
						</div>
								</div>
							</div>

							<div class="mp-reg-section">
								<div class="mp-reg-title"><i class="fas fa-pills"></i> Product Details</div>
								<div class="row">
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Name of Sample</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($edl ?? ''));?>" readonly>
						</div>
						<?php if(mpv_has($edloth)): ?>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Sample (Others)</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($edloth ?? ''));?>" readonly>
						</div>
						<?php endif; ?>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Pharma. Claim</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($pcl ?? ''));?>" readonly>
						</div>
						<?php if(mpv_has($pcloth)): ?>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Pharma. Claim (Others)</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($pcloth ?? ''));?>" readonly>
						</div>
						<?php endif; ?>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Formulation</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($for ?? ''));?>" readonly>
						</div>
						<?php if(mpv_has($foroth)): ?>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Formulation (Others)</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($foroth ?? ''));?>" readonly>
						</div>
						<?php endif; ?>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Sample Quantity</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($qty ?? ''));?>" readonly>
						</div>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Batch No.</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($bno ?? ''));?>" readonly>
						</div>
						<?php if(mpv_has($labelclaim)): ?>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Label Claim Amount</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($labelclaim ?? ''));?>" readonly>
						</div>
						<?php endif; ?>
								</div>
							</div>

							<div class="mp-reg-section">
								<div class="mp-reg-title"><i class="fas fa-industry"></i> Manufacturing &amp; Dates</div>
								<div class="row">
						<?php if(mpv_has($dom)): ?>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Mfg. Date</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($dom ?? ''));?>" readonly>
						</div>
						<?php endif; ?>
						<?php if(mpv_has($doe)): ?>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Expiry Date</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($doe ?? ''));?>" readonly>
						</div>
						<?php endif; ?>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Manufacturer</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($mfg ?? ''));?>" readonly>
						</div>
						<?php if(mpv_has($mfgoth)): ?>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Manufacturer (Others)</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($mfgoth ?? ''));?>" readonly>
						</div>
						<?php endif; ?>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">MAH</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($mah ?? ''));?>" readonly>
						</div>
						<?php if(mpv_has($mahoth)): ?>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">MAH (Others)</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($mahoth ?? ''));?>" readonly>
						</div>
						<?php endif; ?>
								</div>
							</div>

							<div class="mp-reg-section">
								<div class="mp-reg-title"><i class="fas fa-truck"></i> Collection</div>
								<div class="row">
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Collected By (District)</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($cdname ?? ''));?>" readonly>
						</div>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Collected By</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($cby ?? ''));?>" readonly>
						</div>
						<?php if(mpv_has($cbyoth)): ?>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Collected By (Others)</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($cbyoth ?? ''));?>" readonly>
						</div>
						<?php endif; ?>
								</div>
							</div>

							<div class="mp-reg-section">
								<div class="mp-reg-title"><i class="fas fa-vial"></i> Composition &amp; Description</div>
								<div class="row">
						<div class="col-lg-6 col-12 mp-field">
							<label class="mp-lbl">Composition</label>
							<textarea class="form-control" rows="3" readonly><?=htmlspecialchars((string)($comp ?? ''));?></textarea>
						</div>
						<div class="col-lg-6 col-12 mp-field">
							<label class="mp-lbl">Description of Sample</label>
							<textarea class="form-control" rows="3" readonly><?=htmlspecialchars((string)($desp ?? ''));?></textarea>
						</div>
								</div>
							</div>

							<?php if(mpv_has($rmk)): ?>
							<div class="mp-reg-section">
								<div class="mp-reg-title"><i class="fas fa-comment-dots"></i> Remarks</div>
								<div class="row">
						<div class="col-12 mp-field">
							<label class="mp-lbl">Remarks</label>
							<textarea class="form-control" rows="3" readonly><?=htmlspecialchars((string)($rmk ?? ''));?></textarea>
						</div>
								</div>
							</div>
							<?php endif; ?>

							<?php if(mpv_has($sts) || mpv_has($stsrmk)): ?>
							<div class="mp-reg-section">
								<div class="mp-reg-title"><i class="fas fa-clipboard-check"></i> Sample Acceptance</div>
								<div class="row">
						<?php if(mpv_has($sts)): ?>
						<div class="col-lg-4 col-md-6 col-12 mp-field">
							<label class="mp-lbl">Sample Acceptance</label>
							<input type="text" class="form-control" value="<?=htmlspecialchars((string)($sts ?? ''));?>" readonly>
						</div>
						<?php endif; ?>
						<?php if(mpv_has($stsrmk)): ?>
						<div class="col-lg-6 col-12 mp-field">
							<label class="mp-lbl">Acceptance Remarks</label>
							<textarea class="form-control" rows="3" readonly><?=htmlspecialchars((string)($stsrmk ?? ''));?></textarea>
						</div>
						<?php endif; ?>
								</div>
							</div>
							<?php endif; ?>

							<div class="mp-reg-section">
								<div class="mp-reg-title"><i class="fas fa-vials"></i> Test Result</div>
								<div class="table-responsive">
									<table class="table table-bordered table-striped table-hover table-sm">
										<thead>
											<tr class="text-center">
											  <th style="width: 10%">Test</th>
											  <th style="width: 10%">Repetition</th>
											  <th style="width: 10%">Observation</th>
											  <th style="width: 10%">Standard</th>
											  <th style="width: 10%">Result</th>
											  <th style="width: 10%">Test Date</th>
											  <th style="width: 10%">Tested By</th>
											  <th style="width: 10%">Approval Status</th>
											  <th style="width: 10%">Approved By</th>
											  <th style="width: 10%">Remarks</th>
											</tr>
										</thead>
										<tbody>
										<?php
											$qry=mysqli_query($connection,"SELECT parameter,repetition,unit,testDate,testedBy,observation,standard,result,approval,approvedBy, remarks FROM mstestparametertable pt,labresulttable rt WHERE pt.id=rt.parameterID AND rt.registrationID='$regid' AND approval='Approved' ORDER BY ranking ASC");
											while(list($par,$rpt,$unt,$dot,$tby,$obs,$std,$rslt,$appv,$aby, $rmk)=mysqli_fetch_row($qry)){
												list($tbyname)=mysqli_fetch_row(mysqli_query($commondb,"SELECT fullname FROM user_profile_table WHERE username='$tby'"));
												list($abyname)=mysqli_fetch_row(mysqli_query($commondb,"SELECT fullname FROM user_profile_table WHERE username='$aby'"));
												if($unt != ""){$unt = "($unt)";}
										?>
											<tr>
												<td><small><?=$par;?><?=$unt;?></small></td>
												<td class="text-center"><small><?=$rpt;?></small></td>
												<td><small><?=$obs;?></small></td>
												<td><small><?=$std;?></small></td>
												<td><small><?=$rslt;?></small></td>
												<td class="text-center"><small><?=$dot;?></small></td>
												<td><small><?=$tbyname;?></small></td>
												<td><small><?=$appv;?></small></td>
												<td><small><?=$abyname;?></small></td>
												<td><small><?=$rmk;?></small></td>
											</tr>
										<?php } ?>
											<tr>
												<td><small>Final Result</small></td><td><small><b><?=$frslt;?></b></small></td><td><small>Remarks for Final Result</small></td><td colspan="7"><small><b><?=$frmks;?></b></small></td>
											</tr>
										</tbody>
									</table>
								</div>
							</div>

						</div>
						<div class="mp-reg-footer d-flex justify-content-between align-items-center flex-wrap">
							<a href="manager.php" class="btn bg-gradient-secondary mp-back-btn"><i class="fas fa-arrow-left"></i>&nbsp;Back to List</a>
							<a class="btn bg-gradient-primary" href="<?php echo("pdf_report.php?rid=$regid");?>" target="_blank"><i class="fa fa-download"></i>&nbsp;Download PDF</a>
						</div>
					</div>
				</section>
			</div>
		<?php include_once("../includes/footer.php"); ?>
		</div>
	</body>
</html>
