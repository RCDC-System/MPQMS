<!-- Auth -->
<?php include_once("../config/auth_ndtlis.php"); ?>
<?php
	include_once("../config/db_config.php");
	
	$_SESSION['par'] = $_GET["par"];
	
	if($_SESSION['par'] == 1){
		$phead = "New Report";
		$action = "save_update_registration.php";
		$btnlbl ="Save Registration";
		$sid=$inex=$labid=$lab=$cat=$dor=$siteid=$siteoth=$edlid=$edloth=$pcl=$pcloth=$forid=$for=$foroth=$qty=$bno=$dom=$doe=$mfgid=$mfg=$mfgoth=$mahid=$mah=$mahoth=$cby=$comp=$desp=$rmk=$site=$did=$dname=$edl=$for=$cdid=$cdname=$cbyoth=$frslt=$sts=$cbyid=$labelclaim="";
	}
	else{
		$regid=$_GET["rid"];
		$action = "save_update_registration.php";
		$phead = "Edit Report";
		$btnlbl ="Update Registration";
		
		list($sid,$labid,$cat,$dor,$siteid,$siteoth,$edlid,$edloth,$pcl,$pcloth,$forid,$foroth,$qty,$bno,$dom,$doe,$mfgid,$mfgoth,$mahid,$mahoth,$cbyid,$cbyoth,$comp,$desp,$rmk,$labelclaim) = mysqli_fetch_row(mysqli_query($connection,"SELECT sampleID,labID,testCategory,registrationDate,siteID,siteOther,edlID,edlOther,pharmaClaim,pharmaOther,formulationID,formulationOther,sampleQty,batchNo,mfgDate,expDate,manufacturer,manufacturerOther,mahID,mahOther,collectID,collectOther,composition,description,remarks,labelClaim FROM registrationtable WHERE registrationID='".$regid."'"));
		if($dom == "1900-01-01") {$dom = "";} 
		if($doe == "1900-01-01") {$doe = "";}
		list($site,$did,$dname) = mysqli_fetch_row(mysqli_query($commondb,"SELECT ct.center_name,dt.dzongkhag_code,dt.dzongkhag_name FROM ms_dzongkhag_table dt,ms_health_center_table ct WHERE ct.dzongkhag_code=dt.dzongkhag_code AND ct.center_id='".$siteid."'"));
		list($edl) = mysqli_fetch_row(mysqli_query($connection,"SELECT edl FROM msedltable WHERE id='".$edlid."'"));
		list($for) = mysqli_fetch_row(mysqli_query($connection,"SELECT formulation FROM msformulationtable WHERE id='".$forid."'"));
		list($lab,$inex) = mysqli_fetch_row(mysqli_query($connection,"SELECT name,inexcountry FROM msappellatelabtable WHERE id='".$labid."'"));
		list($mfg) = mysqli_fetch_row(mysqli_query($connection,"SELECT name FROM msmanufacturertable WHERE id='".$mfgid."'"));
		list($mah) = mysqli_fetch_row(mysqli_query($connection,"SELECT name FROM msmahtable WHERE id='".$mahid."'"));
		list($cby,$cdid,$cdname) = mysqli_fetch_row(mysqli_query($commondb,"SELECT ct.center_name,dt.dzongkhag_code,dt.dzongkhag_name FROM ms_dzongkhag_table dt,ms_health_center_table ct WHERE ct.dzongkhag_code=dt.dzongkhag_code AND ct.center_id='".$cbyid."'"));

		list($sts,$recDate,$stsrmks) = mysqli_fetch_row(mysqli_query($connection,"SELECT status,receiveDate,remarks FROM samplestatustable WHERE registrationID='$regid'"));

		$rsltqry = "SELECT resultID,parameter,repetition,unit,testDate,testedBy,observation,standard,result,approval,approvedBy,remarks,
                   digital_signature,signature_type,signature_date,signed_by
            FROM mstestparametertable pt,labresulttable rt 
            WHERE pt.id=rt.parameterID AND rt.registrationID='$regid' 
            ORDER BY ranking ASC";

		$rsltcnt = mysqli_num_rows(mysqli_query($connection,$rsltqry)); 
		list($apvcnt) = mysqli_fetch_row(mysqli_query($connection,"SELECT COUNT(*) FROM labresulttable WHERE approval IN('Approved','Disapproved') AND registrationID='$regid'"));
		
		list($frslt,$frmk) = mysqli_fetch_row(mysqli_query($connection,"SELECT result,remarks FROM finalresulttable WHERE registrationID='$regid'"));
	}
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
						<h1 class="m-0"><?=$phead;?></h1>
					  </div>
					  <div class="col-sm-6">
						<ol class="breadcrumb float-sm-right">
						  <li class="breadcrumb-item"><a href="../regtest/manager.php">Manager</a></li>
						  <li class="breadcrumb-item active">Registration</li>
						</ol>
					  </div>
					</div>
				  </div>
				</div>
				
				<section class="content">
					<div class="container-fluid">
						<div class="row">
							<div class="col-12">
								<div class="card card-primary">
									<div class="card-header">
						            	<h3 class="card-title"><i class="fas fa-file-medical text-primary"></i> &nbsp;<b>Registration Details</b> — sample &amp; product information</h3>
						           	</div>
									<form id="form0" class="form-horizontal" method="Post" autocomplete="off" action="<?=$action;?>">
										<div class="card-body">
<div class="mp-reg-body">

  <div class="mp-reg-section">
    <div class="mp-reg-title"><i class="fas fa-flask"></i> Sample Registration</div>
    <div class="row">
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">In / Ex-country <span class="mp-req">*</span></label>
        <select name="inex" id="inex" class="form-control" required>
          <option value="<?=$inex;?>"><?= $inex=="" ? "Select Source (In/Ex-country)" : $inex; ?></option>
          <option value="In-country">In-country</option>
          <option value="Ex-country">Ex-country</option>
        </select>
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Appellate Laboratory <span class="mp-req">*</span></label>
        <div id="labdiv">
          <select name="lab" id="lab" class="form-control" required>
            <option value="<?=$labid;?>"><?= $lab=="" ? "Select Laboratory" : $lab; ?></option>
          </select>
        </div>
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Test Category <span class="mp-req">*</span></label>
        <select name="cat" id="cat" class="form-control" required>
          <option value="<?=$cat;?>"><?= $cat=="" ? "Select Test Category" : $cat; ?></option>
          <option value="Complain">Complain</option>
          <option value="Surveillance">Surveillance</option>
          <option value="Registration">Registration</option>
        </select>
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Registration Date <span class="mp-req">*</span></label>
        <div class="input-group date" data-target-input="nearest">
          <input type="text" class="form-control datetimepicker-input text-center" id="dor" name="dor" value="<?=$dor;?>" placeholder="yyyy-mm-dd" required />
          <div class="input-group-append" data-target="#dor" data-toggle="datetimepicker">
            <div class="input-group-text"><i class="fa fa-calendar"></i></div>
          </div>
        </div>
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Sampling District <span class="mp-req">*</span></label>
        <?php
          $dqry = "SELECT dzongkhag_code,dzongkhag_name FROM ms_dzongkhag_table";
          $rundqry = mysqli_query($commondb,$dqry);
        ?>
        <select name="dzo" id="dzo" class="form-control select2bs4" style="width:100%;" required>
          <option value="<?= $did; ?>"><?= empty($dname) ? "Select Sampling District" : $dname; ?></option>
        <?php
          while(list($id,$val)=mysqli_fetch_row($rundqry)){
            echo("<option value='$id'>$val</option>");
          }
        ?>
        </select>
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Sampling Site <span class="mp-req">*</span></label>
        <div id="sitediv">
          <select name="site" id="site" class="form-control select2bs4" style="width:100%;" required>
            <option value="<?=$siteid;?>"><?= $site=="" ? "Select Sampling Site" : $site; ?></option>
          </select>
        </div>
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Sampling Site (Others)</label>
        <input type="text" name="siteoth" id="siteoth" class="form-control" value="<?=$siteoth;?>" placeholder="Other Sites">
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Sample ID <span class="mp-req">*</span></label>
        <div id="siddiv">
          <input type="text" name="sid" id="sid" class="form-control" value="<?=$sid;?>" placeholder="Enter Sample ID" required>
        </div>
      </div>
    </div>
  </div>

  <div class="mp-reg-section">
    <div class="mp-reg-title"><i class="fas fa-pills"></i> Product Details</div>
    <div class="row">
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Name of Sample <span class="mp-req">*</span></label>
        <?php $qry=mysqli_query($connection,"SELECT id,edl FROM msedltable WHERE status=1");?>
        <select name="sam" id="sam" class="form-control select2bs4" style="width:100%;" required>
          <option value="<?=$edlid;?>"><?= $edl=="" ? "Select Product (EDL)" : $edl; ?></option>
        <?php while(list($id,$val)=mysqli_fetch_row($qry)){ echo("<option value='$id'>$val</option>"); } ?>
        </select>
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Sample (Others)</label>
        <input type="text" name="samoth" id="samoth" class="form-control" value="<?=$edloth;?>" placeholder="Specify other product">
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Pharma. Claim <span class="mp-req">*</span></label>
        <select name="pcl" id="pcl" class="form-control select2bs4" style="width:100%;" required>
          <option value="<?=$pcl;?>"><?= $pcl=="" ? "Select Pharma Claim" : $pcl; ?></option>
          <option value="BP">BP</option>
          <option value="INN">INN</option>
          <option value="IP">IP</option>
          <option value="USP">USP</option>
          <option value="Others">Others</option>
        </select>
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Pharma. Claim (Others)</label>
        <input type="text" name="pcloth" id="pcloth" class="form-control" value="<?=$pcloth;?>" placeholder="Specify other claim">
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Formulation <span class="mp-req">*</span></label>
        <?php $qry=mysqli_query($connection,"SELECT id,formulation FROM msformulationtable WHERE status=1");?>
        <select name="for" id="for" class="form-control select2bs4" style="width:100%;" required>
          <option value="<?=$forid;?>"><?= $for=="" ? "Select Formulation" : $for; ?></option>
        <?php while(list($id,$for)=mysqli_fetch_row($qry)){ echo("<option value='$id'>$for</option>"); } ?>
        </select>
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Formulation (Others)</label>
        <input type="text" name="foroth" id="foroth" class="form-control" value="<?=$foroth;?>" placeholder="Specify other formulation">
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Sample Quantity <span class="mp-req">*</span></label>
        <input type="number" name="qty" id="qty" class="form-control text-center" value="<?=$qty;?>" placeholder="Enter Quantity" required>
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Batch No. <span class="mp-req">*</span></label>
        <input type="text" name="batch" id="batch" class="form-control" value="<?=$bno;?>" placeholder="Enter Batch No" required>
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Label Claim Amount</label>
        <input type="text" name="labelclaim" id="labelclaim" class="form-control" value="<?=htmlspecialchars($labelclaim ?? '');?>" placeholder="e.g. 500 mg / 5 ml">
      </div>
    </div>
  </div>

  <div class="mp-reg-section">
    <div class="mp-reg-title"><i class="fas fa-industry"></i> Manufacturing &amp; Dates</div>
    <div class="row">
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Mfg. Date</label>
        <div class="input-group date" data-target-input="nearest">
          <input type="text" class="form-control datetimepicker-input text-center" id="dom" name="dom" value="<?=$dom;?>" placeholder="yyyy-mm-dd"/>
          <div class="input-group-append" data-target="#dom" data-toggle="datetimepicker">
            <div class="input-group-text"><i class="fa fa-calendar"></i></div>
          </div>
        </div>
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Expiry Date</label>
        <div class="input-group date" data-target-input="nearest">
          <input type="text" class="form-control datetimepicker-input text-center" id="doe" name="doe" value="<?=$doe;?>" placeholder="yyyy-mm-dd"/>
          <div class="input-group-append" data-target="#doe" data-toggle="datetimepicker">
            <div class="input-group-text"><i class="fa fa-calendar"></i></div>
          </div>
        </div>
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Manufacturer <span class="mp-req">*</span></label>
        <?php $qry=mysqli_query($connection,"SELECT id,name FROM msmanufacturertable WHERE status=1");?>
        <select name="mfg" id="mfg" class="form-control select2bs4" style="width:100%;" required>
          <option value="<?=$mfgid;?>"><?= $mfg=="" ? "Select Manufacturer" : $mfg; ?></option>
        <?php while(list($id,$val)=mysqli_fetch_row($qry)){ echo("<option value='$id'>$val</option>"); } ?>
        </select>
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Manufacturer (Others)</label>
        <input type="text" name="mfgoth" id="mfgoth" class="form-control" value="<?=$mfgoth;?>" placeholder="Specify other manufacturer">
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">MAH <span class="mp-req">*</span></label>
        <?php $qry=mysqli_query($connection,"SELECT id,name FROM msmahtable WHERE status=1");?>
        <select name="mah" id="mah" class="form-control select2bs4" style="width:100%;" required>
          <option value="<?=$mahid;?>"><?= $mah=="" ? "Select MAH" : $mah; ?></option>
        <?php while(list($id,$val)=mysqli_fetch_row($qry)){ echo("<option value='$id'>$val</option>"); } ?>
        </select>
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">MAH (Others)</label>
        <input type="text" name="mahoth" id="mahoth" class="form-control" value="<?=$mahoth;?>" placeholder="Specify other MAH">
      </div>
    </div>
  </div>

  <div class="mp-reg-section">
    <div class="mp-reg-title"><i class="fas fa-truck"></i> Collection</div>
    <div class="row">
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Collected By (District) <span class="mp-req">*</span></label>
        <?php $rundqry = mysqli_query($commondb,$dqry); ?>
        <select name="cdzo" id="cdzo" class="form-control select2bs4" style="width:100%;" required>
          <option value="">Select Dzongkhag</option>
          <?php
            while(list($id,$val)=mysqli_fetch_row($rundqry)){
              $selected = ($id == $cdid) ? "selected" : "";
              echo "<option value='$id' $selected>$val</option>";
            }
          ?>
        </select>
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Collected By <span class="mp-req">*</span></label>
        <div id="cbydiv">
          <select name="cby" id="cby" class="form-control select2bs4" style="width:100%;" required>
            <option value="<?=$cbyid;?>"><?= $cby=="" ? "Select Collected By" : $cby; ?></option>
          </select>
        </div>
      </div>
      <div class="col-lg-4 col-md-6 col-12 mp-field">
        <label class="mp-lbl">Collected By (Others)</label>
        <input type="text" name="cbyoth" id="cbyoth" class="form-control" value="<?=$cbyoth;?>" placeholder="Others">
      </div>
    </div>
  </div>

  <div class="mp-reg-section">
    <div class="mp-reg-title"><i class="fas fa-vial"></i> Composition &amp; Description</div>
    <div class="row">
      <div class="col-lg-6 col-12 mp-field">
        <label class="mp-lbl">Composition <span class="mp-req">*</span></label>
        <textarea name="comp" id="comp" rows=3 class="form-control" placeholder="Enter composition..." required><?=$comp;?></textarea>
      </div>
      <div class="col-lg-6 col-12 mp-field">
        <label class="mp-lbl">Description of Sample <span class="mp-req">*</span></label>
        <textarea name="decp" id="decp" rows=3 class="form-control" placeholder="Enter description..." required><?=$desp;?></textarea>
      </div>
    </div>
  </div>

  <?php if($_SESSION['par'] == 1) { ?>
  <div class="mp-reg-section">
    <div class="mp-reg-title"><i class="fas fa-vials"></i> Test Parameters</div>
    <div class="row">
      <div class="col-12 mp-field">
        <select class="par" multiple="multiple" name="parid[]" id="parid" required>
        <?php
          $qry=mysqli_query($connection,"SELECT id,parameter FROM mstestparametertable WHERE status=1 ORDER BY ranking ASC");
          while(list($id,$val)=mysqli_fetch_row($qry)){
            echo("<option value='$id'>$val</option>");
          }
        ?>
        </select>
      </div>
    </div>
  </div>
  <?php } ?>

  <div class="mp-reg-section">
    <div class="mp-reg-title"><i class="fas fa-comment-dots"></i> Remarks</div>
    <div class="row">
      <div class="col-12 mp-field">
        <label class="mp-lbl">Remarks</label>
        <textarea name="rmk" id="rmk" rows=3 class="form-control" placeholder="Enter remarks..."><?=$rmk;?></textarea>
      </div>
    </div>
  </div>

</div>

											<?php if($_SESSION['par'] == 2){	echo("<input type='hidden' name='regid' value='$regid'/>");	} ?>
											<div class="mp-reg-footer d-flex justify-content-between align-items-center flex-wrap">
												<a href="manager.php" class="btn bg-gradient-secondary mp-back-btn"><i class="fas fa-arrow-left"></i>&nbsp;Back to List</a>
												<?php if(($_SESSION['acl'] == 1 || $_SESSION['acl'] == 2) && $frslt == "") { /* RBAC: BFDA/DRA read-only */ ?>
												<button type="submit" class="btn bg-gradient-success mp-reg-save"><i class="fas fa-save"></i>&nbsp;<?=$btnlbl?></button>
												<?php } ?>
											</div>
										</div>
									</form>
								</div>
							</div>	
						</div>	
					</div>
				</section>
			
			<?php 
				if($_SESSION['par'] == 2) { 
				if($frslt == "") { 	
			?>	
				<!-- Remove and Add Parameter -->
				<section class="content">
					<div class="container-fluid">
				        <div class="row">
				          <div class="col-md-6 col-12">
				            <div class="card card-outline card-info collapsed-card">
					            <div class="card-header">
					            	<h3 class="card-title"><i class="fas fa-tasks text-info"></i> &nbsp;<b>Parameters Selected</b></h3>
					                <div class="card-tools">
					                  <button type="button" class="btn btn-tool" data-card-widget="maximize">
					                    <i class="fas fa-expand"></i>
					                  </button>
					                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
					                    <i class="fas fa-plus"></i>
					                  </button>
					                </div>
					              </div>

					              <div class="card-body">
					              	<table class="table table-bordered table-striped">
					              		<tbody>
					              			<?php 
					              				$chk = 0;
												if(($_SESSION['acl']==1) || ($_SESSION['acl']==2 && $_SESSION['usercat']==18)){
													$chk++;
												}
												/* RBAC: BFDA/DRA (acl 7) is read-only — no parameter add/remove. */

					              				$pqry = mysqli_query($connection,"SELECT id,parameter FROM mstestparametertable pt,labresulttable lt WHERE pt.id=lt.parameterID AND registrationID='$regid' ORDER BY ranking ASC");

					              				while(list($id,$par)=mysqli_fetch_row($pqry)){
													if($chk > 0){
														$str = "<a id='delete-report' data-id='$regid-$id' href='javascript:void(0)' title='Remove parameter'><i class='fas fa-trash-alt text-danger'></i></a>";
													}
													else $str = "";

													echo("<tr><td>$par</td><td class='text-center'>$str</td></tr>");
												}
					              			?>
					              		</tbody>
					              	</table>	
					              </div>
				            </div>
				          </div>
				       
				        <?php if($chk > 0){ ?>  
				          <div class="col-md-6 col-12">
				            <div class="card card-outline card-info collapsed-card">
					            <div class="card-header">
					            	<h3 class="card-title"><i class="fas fa-plus-circle text-info"></i> &nbsp;<b>Add Parameter</b></h3>
					                <div class="card-tools">
					                  <button type="button" class="btn btn-tool" data-card-widget="maximize">
					                    <i class="fas fa-expand"></i>
					                  </button>
					                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
					                    <i class="fas fa-plus"></i>
					                  </button>
					                </div>
					             </div>
					            	
								<div class="card-body">
									<form id="form1" class="form-horizontal" autocomplete="off" method="Post" action="save_parameter.php">	
										<input type="hidden" name='rid' value='<?=$regid;?>' required>
										<div class="row">
										  <div class="col-12">
											<div class="form-group">
											  <select class="par" multiple="multiple" name="newparid[]" id="newparid" required>
											<?php
												$qry=mysqli_query($connection,"SELECT id,parameter FROM mstestparametertable ORDER BY ranking ASC");
												while(list($id,$val)=mysqli_fetch_row($qry)){
													echo("<option value='$id'>$val</option>");
												}		
											?>	
											  </select>
											</div>
											<div class="form-group">
											  <input type="submit" value="Save Parameter" class="btn bg-gradient-success float-right">
											</div>
										  </div>
										</div>
									</form>	
								</div>
				            </div>
				          </div>
				        <?php } ?>  
				        </div>
					</div>		
				</section>	
			<?php 
				} 
				if(($_SESSION['acl']==1) || ($_SESSION['acl']==2 && $_SESSION['usercat']==18)){ /* RBAC: BFDA/DRA read-only */
			?>	
				
				<!-- Sample Accept/Reject -->
				<section class="content">
					<div class="container-fluid">
				        <div class="row">
				          <div class="col-12">
				            <div class="card card-outline card-warning collapsed-card">
					            <div class="card-header">
					            	<h3 class="card-title"><i class="fas fa-clipboard-check text-warning"></i> &nbsp;<b>Sample Acceptance</b></h3>
					                <div class="card-tools">
					                  <button type="button" class="btn btn-tool" data-card-widget="maximize">
					                    <i class="fas fa-expand"></i>
					                  </button>
					                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
					                    <i class="fas fa-plus"></i>
					                  </button>
					                </div>
					              </div>

					              <div class="card-body">
						            <form id="form2" class="form-horizontal" method="Post" autocomplete="off" action="save_update_details.php">  	
						              	<input type='hidden' name='rid' value="<?=$regid?>" required>
						              	<input type='hidden' name='type' value="ssts" required>
						            <?php 
						            	if($sts == "Accepted"){ $chk1 = "Checked"; $chk2 = ""; }
						            	else if($sts == "Rejected"){ $chk1 = ""; $chk2 = "Checked"; }
						            	else {	$chk1 = $chk2 = "";}
						             ?>  	
						              	<div class="form-group row">
											<label  class="col-sm-3 col-form-label-sm">Acceptance</label>
											<div class="col-sm-3">
												<div class="form-check-inline">
													<input class="form-check-input" type='radio' name='sts' value="Accepted" <?=$chk1;?> required>
													<label class="form-check-label">Accepted</label>
												</div>
												<div class="form-check-inline">
													<input class="form-check-input" type='radio' name='sts' value="Rejected" <?=$chk2;?> required>
													<label class="form-check-label">Rejected</label>
												</div>
											</div>
											<label class="col-sm-3 col-form-label-sm">Receive Date</label>
											<div class="col-sm-3 input-group date" data-target-input="nearest">
												<input type="text" class="form-control datetimepicker-input text-center" id="recDate" name="recDate" value="<?=$recDate;?>" required />
												<div class="input-group-append" data-target="#recDate" data-toggle="datetimepicker">
													<div class="input-group-text"><i class="fa fa-calendar"></i></div>
												</div>
											</div>
										</div>
										<div class="form-group row">
											<label  class="col-sm-3 col-form-label-sm">Remarks</label>
											<textarea name="rmks" id="rmks" class="col-sm-6 form-control" placeholder="Enter remarks..."><?=$stsrmks;?></textarea>
										</div>		
									<?php if($rsltcnt != $apvcnt){ ?>
										<input type="submit" value="Update Status" class="btn bg-gradient-success float-right">
									<?php } ?>
									</form>  
						          </div>
				            </div>
				          </div>
				        </div>
					</div>		
				</section>	
			
			<?php 
				if($sts == "Accepted"){ 
			?>	
				<!-- Test Result -->
				<section class="content">
					<div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card card-outline card-success collapsed-card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-vials text-success"></i> &nbsp;<b>Test Result</b></h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="maximize"><i class="fas fa-expand"></i></button>
                            <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button>
                        </div>
                    </div>

                    <div class="card-body">
                        <form id="form3" class="form-horizontal" method="Post" autocomplete="off" action="update_result.php">
                            <input type="hidden" name="regid" value="<?=$regid;?>">
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr class="text-center">
                                            <th style="width: 10%">Test</th>
                                            <th style="width: 5%">Repetition</th>
                                            <th style="width: 15%">Observation</th>
                                            <th style="width: 10%">Standard</th>
                                            <th style="width: 10%">Result</th>
                                            <th style="width: 12%">Test Date</th>
                                            <th style="width: 10%">Tested By</th>
                                            <th style="width: 10%">Approval Status</th>
                                            <th style="width: 10%">Approved By</th>
                                            <th style="width: 8%">Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php
                                    $runqry = mysqli_query($connection, $rsltqry);
                                    $hasSignature = false;
                                    $signaturePreview = '';
                                    $signedBy = '';
                                    $signatureDate = '';

                                    while (list($rid, $par, $rpt, $unt, $dot, $tby, $obs, $std, $rslt, $appv, $aby, $rmk,
                                               $digital_signature, $signature_type, $signature_date, $signed_by) = mysqli_fetch_row($runqry)) {

                                        list($tbyname) = mysqli_fetch_row(mysqli_query($commondb, "SELECT fullname FROM user_profile_table WHERE username='$tby'"));
                                        list($abyname) = mysqli_fetch_row(mysqli_query($commondb, "SELECT fullname FROM user_profile_table WHERE username='$aby'"));
                                        if ($unt != "") $unt = "($unt)";

                                        // Capture the first non-empty signature we find (we will show only one)
                                        if (!$hasSignature && !empty($digital_signature)) {
                                            $hasSignature = true;
                                            $signaturePreview = $digital_signature;
                                            $signedBy = $signed_by;
                                            $signatureDate = $signature_date;
                                        }
                                    ?>
                                        <tr>
                                            <td><small><input type="hidden" name="rid[]" value="<?=$rid;?>"/><?=$par;?><?=$unt;?></small></td>
                                            <td>
                                                <select name="rpt[]" class="form-control" aria-label="Repetition" title="Repetition">
                                                    <option value="<?=$rpt;?>"><?=$rpt;?></option>
                                                    <option value="1">1</option>
                                                    <option value="2">2</option>
                                                    <option value="3">3</option>
                                                </select>
                                            </td>
                                            <td><textarea name="obs[]" class="form-control" rows="2" placeholder="Observation"><?=$obs;?></textarea></td>
                                            <td><textarea name="std[]" class="form-control" rows="2" placeholder="Standard"><?=$std;?></textarea></td>
                                            <td>
                                                <select name="rslt[]" class="form-control" aria-label="Result" title="Result">
                                                    <option value="<?=$rslt;?>"><?=$rslt;?></option>
                                                    <option value="Complies">Complies</option>
                                                    <option value="Does not comply">Does not comply</option>
                                                    <option value="Inconclusive">Inconclusive</option>
                                                </select>
                                            </td>
                                            <td>
                                                <div class="input-group date" data-target-input="nearest">
                                                    <input type="text" name="dot[]" id="testDate<?=$rid;?>"
                                                           class="form-control datetimepicker-input text-center"
                                                           data-target="#testDate<?=$rid;?>"
                                                           value="<?=$dot;?>" placeholder="yyyy-mm-dd"/>
                                                    <div class="input-group-append" data-target="#testDate<?=$rid;?>" data-toggle="datetimepicker">
                                                        <div class="input-group-text"><i class="fa fa-calendar"></i></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <?php
$usrqry = mysqli_query($commondb, "
    SELECT pt.username, pt.fullname
    FROM user_system_access_table ut,
         user_profile_table pt,
         login_table lt
    WHERE ut.username = pt.username
      AND pt.username = lt.username
      AND pt.center_id = '997'
      AND ut.system_id = 9
      AND user_category = 18
      AND lt.account_status = 1
      AND pt.fullname IN ('Amin Ngawang Tashi', 'Sonam Gyeltshen')
");
?>

<select name="tby[]" class="form-control" aria-label="Tested By" title="Tested By">
    <option value="">Select Tested By</option>

    <?php
    while (list($uid, $usr) = mysqli_fetch_row($usrqry)) {
        $selected = ($uid == $tby) ? "selected" : "";
        echo "<option value='" . htmlspecialchars($uid) . "' $selected>"
           . htmlspecialchars($usr)
           . "</option>";
    }
    ?>
</select>
                                            </td>
                                            <td>
                                                <select name="appv[]" class="form-control" aria-label="Approval Status" title="Approval Status">
                                                    <option value="<?=$appv;?>"><?=$appv;?></option>
                                                    <?php if ($_SESSION['acl'] == 1) { ?>
                                                        <option value="Approved">Approved</option>
                                                        <option value="Disapproved">Disapproved</option>
                                                        <option value="Pending">Pending</option>
                                                    <?php } ?>
                                                </select>
                                            </td>
                                            <td>
                                                <?php
                                                $usrqry = mysqli_query($commondb, "SELECT pt.username,pt.fullname FROM user_system_access_table ut,user_profile_table pt, login_table lt WHERE ut.username=pt.username AND pt.username=lt.username AND pt.center_id='997' AND ut.system_id=9 AND access_level=1 AND lt.account_status=1");
                                                ?>
                                                <select name="apvby[]" class="form-control" aria-label="Approved By" title="Approved By">
                                                    <option value="<?=$aby;?>"><?=$abyname;?></option>
                                                    <?php while (list($uid, $usr) = mysqli_fetch_row($usrqry)) {
                                                        echo "<option value='$uid'>$usr</option>";
                                                    } ?>
                                                </select>
                                            </td>
                                            <td><textarea name="rmk[]" class="form-control" rows="2" placeholder="Remarks"><?=$rmk;?></textarea></td>
                                        </tr>
                                    <?php } // end while – NO signature code inside the loop any more ?>
                                    </tbody>
                                </table>
                            </div>
<!-- ========== SINGLE SIGNATURE SECTION ========== -->
<div class="row mt-4">
    <div class="col-lg-6 col-md-8 col-12">
        <div class="p-3 border rounded bg-light text-left mp-signature-box">

            <div class="mb-2">
            </div>

            <?php if ($hasSignature): ?>

                <div class="mp-signature-preview">

                    <img src="<?= htmlspecialchars($signaturePreview) ?>"
                         class="mp-signature-image"
                         title="Signed by <?= htmlspecialchars($signedBy) ?> on <?= htmlspecialchars($signatureDate) ?>">

                </div>

                <div class="mt-2">
                    <small class="text-success d-block">
                        Signed by
                        <strong><?= htmlspecialchars($signedBy) ?></strong>
                        on
                        <?= htmlspecialchars($signatureDate) ?>
                    </small>
                </div>

                <button type="button"
                        class="btn btn-sm btn-outline-secondary mt-2 add-signature-btn"
                        data-toggle="modal"
                        data-target="#signatureModal">
                    <i class="fas fa-edit"></i>
                    Change Signature
                </button>

            <?php else: ?>

                <button type="button"
                        class="btn btn-primary add-signature-btn"
                        data-toggle="modal"
                        data-target="#signatureModal">
                    <i class="fas fa-pen-fancy"></i>
                    Add Digital Signature
                </button>

            <?php endif; ?>

        </div>
    </div>
</div>
<!-- ========== END SINGLE SIGNATURE ========== -->
                            <?php if ($_SESSION['acl'] != 7) { /* RBAC */ ?>
                                <input type="submit" value="Update Results" class="btn bg-gradient-success float-right mt-3">
                            <?php } ?>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
					<!-- Signature Modal -->
<div class="modal fade" id="signatureModal" tabindex="-1" role="dialog" aria-labelledby="signatureModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h5 class="modal-title" id="signatureModalLabel">
                    <i class="fas fa-pen-fancy"></i> Digital Signature
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="signatureForm" enctype="multipart/form-data">
                    <input type="hidden" name="result_id" id="sig_result_id">
                    <input type="hidden" name="regid" value="<?=$regid;?>">
                    
                    <!-- Signature Type Selection -->
                    <div class="form-group">
                        <label>Signature Method <span class="text-danger">*</span></label>
                        <div class="btn-group btn-group-toggle w-100" data-toggle="buttons">
                            <label class="btn btn-outline-primary active" id="drawBtn">
                                <input type="radio" name="sig_method" value="draw" checked> 
                                <i class="fas fa-pencil-alt"></i> Draw Signature
                            </label>
                            <label class="btn btn-outline-success" id="uploadBtn">
                                <input type="radio" name="sig_method" value="upload"> 
                                <i class="fas fa-upload"></i> Upload Signature
                            </label>
                        </div>
                    </div>

                    <!-- Draw Signature Area -->
                    <div id="drawArea">
                        <div class="form-group">
                            <label>Sign Below <span class="text-danger">*</span></label>
                            <div class="signature-wrapper" style="border:2px solid #ccc; border-radius:5px; position:relative; background:#fff;">
                                <canvas id="signatureCanvas" width="700" height="200" style="width:100%; height:200px; cursor:crosshair; touch-action:none;"></canvas>
                                <div class="signature-controls mt-2">
                                    <button type="button" class="btn btn-sm btn-danger" id="clearSignature">
                                        <i class="fas fa-eraser"></i> Clear
                                    </button>
                                    <button type="button" class="btn btn-sm btn-info" id="undoSignature">
                                        <i class="fas fa-undo"></i> Undo
                                    </button>
                                </div>
                            </div>
                            <small class="form-text text-muted">Use your mouse or touch to draw your signature</small>
                        </div>
                    </div>

                    <!-- Upload Signature Area -->
                    <div id="uploadArea" style="display:none;">
                        <div class="form-group">
                            <label>Upload Signature Image <span class="text-danger">*</span></label>
                            <div class="custom-file">
                                <input type="file" class="custom-file-input" id="sigImageInput" name="sig_image" accept="image/*">
                                <label class="custom-file-label" for="sigImageInput">Choose signature image...</label>
                            </div>
                            <small class="form-text text-muted">Supported formats: PNG, JPG, JPEG, GIF (max 2MB)</small>
                            <div id="imagePreview" class="mt-2" style="display:none;">
                                <img id="sigPreview" src="#" alt="Signature Preview" style="max-height:150px; border:1px solid #ddd; border-radius:5px; padding:5px;">
                            </div>
                        </div>
                    </div>

                    <!-- Signer Name -->
                    <div class="form-group">
                        <label>Signer's Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="signer_name" id="signerName" 
                               placeholder="Enter full name" required>
                    </div>

                    <!-- Signature Date -->
                    <div class="form-group">
                        <label>Signature Date</label>
                        <input type="text" class="form-control datetimepicker-input text-center" 
                               id="sigDate" name="sig_date" value="<?=date('Y-m-d H:i:s');?>">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveSignature">
                    <i class="fas fa-save"></i> Save Signature
                </button>
            </div>
        </div>
    </div>
</div>		
				</section>
			<?php 
				//if($rsltcnt == $apvcnt){
			 ?>	
				<!-- Final -->
				<section class="content">
					<div class="container-fluid">
				        <div class="row">
				          <div class="col-12">
				            <div class="card card-outline card-primary collapsed-card">
					            <div class="card-header">
					            	<h3 class="card-title"><i class="fas fa-check-circle text-primary"></i> &nbsp;<b>Final Result</b></h3>
					                <div class="card-tools">
					                  <button type="button" class="btn btn-tool" data-card-widget="maximize">
					                    <i class="fas fa-expand"></i>
					                  </button>
					                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
					                    <i class="fas fa-plus"></i>
					                  </button>
					                </div>
					              </div>

					              <div class="card-body">
						            <form id="form4" class="form-horizontal" method="Post" autocomplete="off" action="save_update_details.php">  	
						              	<input type='hidden' name='rid' value="<?=$regid?>" required>
						              	<input type='hidden' name='type' value="frslt" required>
						            <?php 
						            	if($frslt == "Complies"){ $chk1 = "Checked"; $chk2 = ""; $chk3 = "";}
						            	else if($frslt == "Does not comply"){ $chk1 = ""; $chk2 = "Checked"; $chk3 = "";}
						            	else if($frslt == "Inconclusive"){ $chk1 = ""; $chk2 = ""; $chk3 = "Checked";}
						            	else {	$chk1 = $chk2 = $chk3 = "";}
						             ?>  
						              	<div class="form-group row">
											<label  class="col-sm-2 col-form-label-sm">Result</label>
											<div class="col-sm-3">
												<div class="form-check-inline">
													<input class="form-check-input" type='radio' name='rslt' value="Complies" <?=$chk1;?> required>
													<label class="form-check-label">Complies</label>
												</div>
												<div class="form-check-inline">
													<input class="form-check-input" type='radio' name='rslt' value="Does not comply" <?=$chk2;?> required>
													<label class="form-check-label">Does not comply</label>
												</div>
												<div class="form-check-inline">
													<input class="form-check-input" type='radio' name='rslt' value="Inconclusive" <?=$chk3;?> required>
													<label class="form-check-label">Inconclusive</label>
												</div>
											</div>
											
											<label  class="col-sm-2 col-form-label-sm">Remarks</label>
											<textarea name="rmks" id="rmks" class="col-sm-4 form-control" placeholder="Enter remarks..."><?=$frmk;?></textarea>
										</div>
										<?php if($_SESSION['acl']!=7){ /* RBAC: BFDA/DRA read-only */ ?>
										<input type="submit" value="Update Final Result" class="btn bg-gradient-success float-right">
										<?php } ?>
									</form>
						          </div>
				            </div>
				          </div>
				        </div>
					</div>		
				</section>
			<?php  } } } ?>
			</div>
		<?php include_once("../includes/footer.php"); ?>
		</div>

		<!-- modern collapsed multi-select for the Test Parameters section (presentation only) -->
		<script src="../dist/js/mpqms-select2multi.js"></script>
		<script>
	var mpRegId = <?= (isset($regid) && $_SESSION['par']==2) ? (int)$regid : 0 ?>;

	function mpToast(icon, text){ Swal.fire({ icon: icon, text: text, timer: 1600, showConfirmButton: false }); }

	// Reload ONLY the content area (no full page reload), then re-init widgets/handlers.
	function mpReloadContent(){
		var y = $(window).scrollTop();
		$('.content-wrapper').load(window.location.href + ' .content-wrapper > *', function(){
			mpInitReg();
			$(window).scrollTop(y);
		});
	}

	function mpSubmit($form, afterSuccess){
		$.post($form.attr('action'), $form.serialize() + '&ajax=1', function(res){
			if(res && res.status === 'success'){ mpToast('success', res.message || 'Saved successfully!'); afterSuccess(res); }
			else { mpToast('error', (res && res.message) || 'Failed to save.'); }
		}, 'json').fail(function(){ mpToast('error', 'Request failed. Please try again.'); });
	}

	var mpValidateCfg = {
		errorElement: 'span',
		errorPlacement: function (error, element) { error.addClass('invalid-feedback'); element.closest('.form-group').append(error); },
		highlight: function (el) { $(el).addClass('is-invalid'); },
		unhighlight: function (el) { $(el).removeClass('is-invalid'); }
	};
	function mpBindForm(sel, afterSuccess){
		var $f = $(sel); if(!$f.length) return;
		$f.validate($.extend({}, mpValidateCfg, { submitHandler: function(form){ mpSubmit($(form), afterSuccess); return false; } }));
	}

	// Param delete — delegated so it survives content reloads (bound once).
	$(document).on('click', '#delete-report', function(e){ e.preventDefault(); mpDeleteParam($(this).data('id')); });
	function mpDeleteParam(rid){
		Swal.fire({ title:'Do you really want to delete this parameter along with result?', icon:'warning', showCancelButton:true, confirmButtonColor:'#d33', cancelButtonColor:'#3085d6', confirmButtonText:'Yes, delete it!', allowOutsideClick:false })
		.then(function(result){
			if(result.isConfirmed){
				$.ajax({ url:'delete.php', type:'POST', data:{ rid:rid, rtyp:'P' }, dataType:'json' })
				.done(function(response){ mpToast((response&&response.status)||'success', (response&&response.message)||'Deleted.'); mpReloadContent(); })
				.fail(function(){ mpToast('error','Unable to delete. Please try again.'); });
			}
		});
	}

	function mpInitWarnings(){
		// Batch-duplicate and short-expiry warnings are surfaced as professional fixed TOP TOAST
		// notifications (toastr), not an inline banner. The detection logic is unchanged (AJAX
		// duplicate check, calendar-based 6-month calc, stale-response sequence guard, error
		// handling); only the rendering target changed. Each condition toasts once per distinct
		// value so repeated checks (blur / debounced keyup / change) do not spam the user.
		if(window.toastr){ toastr.options = { closeButton:true, progressBar:true, positionClass:'toast-top-right', preventDuplicates:true, newestOnTop:true, timeOut:7000, extendedTimeOut:2500 }; }
		var lastBatchWarn = null, lastExpiryWarn = null;
		function chkBatch(){
			var b = $.trim($('#batch').val());
			if(b === ''){ lastBatchWarn = null; return; }
			var seq = ++batchSeq;   // sequence token — only the latest check is allowed to act.
			$.getJSON('check_batch.php', { batch:b, rid:mpRegId })
			.done(function(res){
				if(seq !== batchSeq){ return; }   // a newer batch check superseded this one -> discard the stale response
				if(res && res.exists){
					if(lastBatchWarn !== b && window.toastr){   // only notify when the duplicate condition is newly entered
						lastBatchWarn = b;
						toastr.warning('Batch No. "'+b+'" is already registered in '+res.count+' earlier record'+(res.count>1?'s':'')+'. Please verify the batch number before continuing.', 'Duplicate Batch Number');
					}
				} else { lastBatchWarn = null; }
			})
			.fail(function(){
				if(seq !== batchSeq){ return; }   // stale failure -> ignore
				// Never silently assume the batch is free when the check itself failed — surface a safe system message.
				lastBatchWarn = null;             // allow a retry to re-notify
				if(window.toastr){ toastr.error('Unable to verify the batch number right now. Please check your connection and re-enter the batch number to retry.', 'Batch Check Failed'); }
			});
		}
		function chkExpiry(){
			var v = $.trim($('#doe').val());
			if(v === '' || v === '1900-01-01'){ lastExpiryWarn = null; return; }
			var exp = moment(v, ['YYYY-MM-DD','DD-MM-YYYY','MM/DD/YYYY'], true); if(!exp.isValid()){ exp = moment(v); }
			if(!exp.isValid()){ lastExpiryWarn = null; return; }
			var today = moment().startOf('day'), six = moment(today).add(6,'months');
			var key = exp.format('YYYY-MM-DD');
			if(exp.isBefore(today)){
				if(lastExpiryWarn !== 'exp:'+key && window.toastr){ lastExpiryWarn = 'exp:'+key; toastr.error('This product has already expired (Expiry: '+exp.format('DD-MM-YYYY')+'). Please verify the expiry date before continuing.', 'Expired Product'); }
			} else if(exp.isBefore(six)){
				if(lastExpiryWarn !== 'short:'+key && window.toastr){ lastExpiryWarn = 'short:'+key; toastr.warning('Expiry Date is less than 6 months away (Expiry: '+exp.format('DD-MM-YYYY')+'). Please verify the expiry date before continuing.', 'Short Expiry (< 6 Months)'); }
			} else { lastExpiryWarn = null; }
		}
		var t, batchSeq = 0;
		$('#batch').off('.mpw').on('blur.mpw change.mpw', chkBatch).on('keyup.mpw', function(){ clearTimeout(t); t=setTimeout(chkBatch,400); });
		$('#doe').off('.mpw').on('change.mpw blur.mpw change.datetimepicker', chkExpiry);
		// Do NOT run the duplicate-batch check on load — in Edit mode the batch field is pre-filled
		// with the record's own (unchanged) value, so it must only run when the user actually edits
		// the Batch No. (blur / change / keyup above). Expiry still evaluates on load.
		chkExpiry();
	}

	// (Re)initialise all in-content widgets, cascade handlers and AJAX form submitters.
	function mpInitReg(){
		try {
			$("#dzo").off('change.mp').on('change.mp', function(){
				var inex=$('#inex').val(), did=$('#dzo').val(), dor=$('#dor').val();
				$("#sitediv").load("../load_site.php?par1="+did+"&par2=S", function(){ $('#site').select2({ theme:'bootstrap4' }); });
				$("#siddiv").load("generate_sid.php?par1="+did+"&par2="+dor+"&par3="+inex);
			});
			$("#inex").off('change.mp').on('change.mp', function(){ $("#labdiv").load("load_lab.php?par1="+$('#inex').val()); });
			$("#cdzo").off('change.mp').on('change.mp', function(){ $("#cbydiv").load("../load_site.php?par1="+$('#cdzo').val()+"&par2=C", function(){ $('#cby').select2({ theme:'bootstrap4' }); }); });
			$("#dor").off('change.mp').on('change.mp', function(){ var inex=$('#inex').val(), did=$('#dzo').val(), dor=$('#dor').val(); $("#siddiv").load("generate_sid.php?par1="+did+"&par2="+dor+"&par3="+inex); });
		} catch(e){}
		try { if(window.mpqmsMultiselectDropdown){ mpqmsMultiselectDropdown('#parid','Test Parameters'); mpqmsMultiselectDropdown('#newparid','Test Parameters'); } else { $('.par').bootstrapDualListbox(); } } catch(e){}
		try { $('.select2bs4').select2({ theme:'bootstrap4' }); } catch(e){}
		$('#dor,#recDate,#dom,#doe').each(function(){ 
    try { 
        $(this).datetimepicker({ format:'YYYY-MM-DD' }); 
    } catch(e){} 
});

$('input[name="dot[]"]').each(function(){
    try {
        $(this).datetimepicker({
            format: 'YYYY-MM-DD'
        });
    } catch(e){}
});
		try {
			mpBindForm('#form0', function(res){ if(res && res.isnew){ window.location='manager.php'; } else { mpReloadContent(); } });
			mpBindForm('#form1', function(){ mpReloadContent(); });
			mpBindForm('#form2', function(){ mpReloadContent(); });
			mpBindForm('#form3', function(){ mpReloadContent(); });
			mpBindForm('#form4', function(){ mpReloadContent(); });
		} catch(e){}
		try { mpInitWarnings(); } catch(e){}
	}

	$(function(){ mpInitReg(); });
	/* ========== Digital Signature Logic ========== */
/* ========== Digital Signature Logic (ONE signature per registration) ========== */
(function () {
    let canvas, ctx, isDrawing = false, lastX = 0, lastY = 0;
    let strokes = [];
    let currentStroke = [];

    function initCanvas() {
        canvas = document.getElementById('signatureCanvas');
        if (!canvas) return;
        ctx = canvas.getContext('2d');
        ctx.strokeStyle = '#000';
        ctx.lineWidth = 2.5;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';

        // Remove old listeners to avoid duplicates after content reloads
        canvas.onmousedown = canvas.onmousemove = canvas.onmouseup = canvas.onmouseout = null;
        canvas.ontouchstart = canvas.ontouchmove = canvas.ontouchend = null;

        canvas.addEventListener('mousedown', startDraw);
        canvas.addEventListener('mousemove', draw);
        canvas.addEventListener('mouseup', endDraw);
        canvas.addEventListener('mouseout', endDraw);

        canvas.addEventListener('touchstart', function (e) {
            e.preventDefault();
            const t = e.touches[0];
            const rect = canvas.getBoundingClientRect();
            startDraw({ offsetX: t.clientX - rect.left, offsetY: t.clientY - rect.top });
        });
        canvas.addEventListener('touchmove', function (e) {
            e.preventDefault();
            const t = e.touches[0];
            const rect = canvas.getBoundingClientRect();
            draw({ offsetX: t.clientX - rect.left, offsetY: t.clientY - rect.top });
        });
        canvas.addEventListener('touchend', endDraw);
    }

    function startDraw(e) {
        isDrawing = true;
        [lastX, lastY] = [e.offsetX, e.offsetY];
        currentStroke = [{ x: lastX, y: lastY }];
    }
    function draw(e) {
        if (!isDrawing) return;
        ctx.beginPath();
        ctx.moveTo(lastX, lastY);
        ctx.lineTo(e.offsetX, e.offsetY);
        ctx.stroke();
        [lastX, lastY] = [e.offsetX, e.offsetY];
        currentStroke.push({ x: lastX, y: lastY });
    }
    function endDraw() {
        if (isDrawing && currentStroke.length > 1) strokes.push(currentStroke);
        isDrawing = false;
        currentStroke = [];
    }
    function clearCanvas() {
        if (!ctx || !canvas) return;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        strokes = [];
    }
    function undoStroke() {
        if (strokes.length === 0) return;
        strokes.pop();
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        strokes.forEach(stroke => {
            ctx.beginPath();
            ctx.moveTo(stroke[0].x, stroke[0].y);
            for (let i = 1; i < stroke.length; i++) ctx.lineTo(stroke[i].x, stroke[i].y);
            ctx.stroke();
        });
    }

    // Toggle Draw / Upload
    $(document).on('change', 'input[name="sig_method"]', function () {
        if (this.value === 'draw') {
            $('#drawArea').show();
            $('#uploadArea').hide();
        } else {
            $('#drawArea').hide();
            $('#uploadArea').show();
        }
    });

    $(document).on('click', '#clearSignature', clearCanvas);
    $(document).on('click', '#undoSignature', undoStroke);

    // Image preview
    $(document).on('change', '#sigImageInput', function () {
        const file = this.files[0];
        if (file) {
            if (file.size > 2 * 1024 * 1024) {
                Swal.fire('Error', 'Image must be smaller than 2 MB', 'error');
                this.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = e => {
                $('#sigPreview').attr('src', e.target.result);
                $('#imagePreview').show();
            };
            reader.readAsDataURL(file);
            $(this).next('.custom-file-label').text(file.name);
        }
    });

    // Open modal – reset everything
    $(document).on('click', '.add-signature-btn', function () {
        $('#sig_result_id').val('');               // we no longer use per-row id
        $('#signatureForm')[0].reset();
        clearCanvas();
        $('#imagePreview').hide();
        $('#drawArea').show();
        $('#uploadArea').hide();
        $('input[name="sig_method"][value="draw"]').prop('checked', true).parent().addClass('active');
        $('input[name="sig_method"][value="upload"]').parent().removeClass('active');
        $('#signerName').val('');
        $('#sigDate').val(new Date().toISOString().slice(0, 19).replace('T', ' '));
    });

    // Save Signature – ONE signature for the whole registration
    $(document).on('click', '#saveSignature', function () {
        const method = $('input[name="sig_method"]:checked').val();
        const signer = $('#signerName').val().trim();
        const regid  = $('input[name="regid"]').val() || '<?= isset($regid) ? (int)$regid : 0 ?>';

        if (!signer) {
            Swal.fire('Error', 'Please enter signer name', 'error');
            return;
        }
        if (!regid || regid == 0) {
            Swal.fire('Error', 'Registration ID missing', 'error');
            return;
        }

        const formData = new FormData();
        formData.append('regid', regid);
        formData.append('sig_method', method);
        formData.append('signer_name', signer);
        formData.append('sig_date', $('#sigDate').val());

        if (method === 'draw') {
            // Check if canvas is blank
            const blank = document.createElement('canvas');
            blank.width = canvas.width;
            blank.height = canvas.height;
            if (canvas.toDataURL() === blank.toDataURL() || strokes.length === 0) {
                Swal.fire('Error', 'Please draw your signature first', 'error');
                return;
            }
            formData.append('signature_data', canvas.toDataURL('image/png'));
        } else {
            const fileInput = document.getElementById('sigImageInput');
            if (!fileInput.files.length) {
                Swal.fire('Error', 'Please select an image', 'error');
                return;
            }
            formData.append('sig_image', fileInput.files[0]);
        }

        // Disable button while uploading
        const $btn = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

        $.ajax({
            url: 'save_signature.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                if (res && res.status === 'success') {
                    Swal.fire({ icon: 'success', text: res.message || 'Signature saved', timer: 1500, showConfirmButton: false });
                    $('#signatureModal').modal('hide');
                    if (typeof mpReloadContent === 'function') mpReloadContent();
                    else location.reload();
                } else {
                    Swal.fire('Error', (res && res.message) || 'Failed to save signature', 'error');
                }
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                Swal.fire('Error', 'Server error. Check console / network tab.', 'error');
            },
            complete: function () {
                $btn.prop('disabled', false).html('<i class="fas fa-save"></i> Save Signature');
            }
        });
    });

    // Init canvas when modal is fully shown
    $('#signatureModal').on('shown.bs.modal', function () {
        initCanvas();
        const wrapper = canvas.parentElement;
        canvas.width  = wrapper.clientWidth;
        canvas.height = 200;
        clearCanvas();
    });
})();
	</script>
	<style>

		/* Blinking / notification style for duplicate batch & expiry warnings */
.mp-blink-warn {
    background: #fff3cd;
    border: 1px solid #ffc107;
    color: #856404;
    padding: 10px 14px;
    border-radius: 6px;
    margin-bottom: 8px;
    font-weight: 500;
    animation: mp-blink 1.2s ease-in-out infinite;
}

.mp-blink-warn.mp-blink-danger {
    background: #f8d7da;
    border-color: #f5c6cb;
    color: #721c24;
}

@keyframes mp-blink {
    0%, 100% { opacity: 1; box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.4); }
    50%       { opacity: 0.55; box-shadow: 0 0 0 6px rgba(255, 193, 7, 0); }
}

/* =========================================================
   PROFESSIONAL DIGITAL SIGNATURE PREVIEW
   ========================================================= */

/* Main signature container */
.mp-signature-box {
    width: 100%;
    max-width: 500px;
    padding: 12px 14px;
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 8px;
}

/* Signature heading */
.mp-signature-header {
    display: flex;
    align-items: center;
    gap: 7px;
    margin-bottom: 8px;
    font-size: 13px;
    font-weight: 600;
    color: #495057;
}

/* =========================================================
   FIXED SIGNATURE PREVIEW
   ========================================================= */

.mp-signature-preview {
    width: 220px;
    height: 80px;

    display: flex;
    align-items: center;
    justify-content: center;

    background: #ffffff;
    border: 1px solid #dcdcdc;
    border-radius: 6px;

    overflow: hidden;
}

/* Actual signature image */
.mp-signature-image {
    display: block;

    width: 100%;
    height: 100%;

    max-width: 100%;
    max-height: 100%;

    object-fit: contain;
    object-position: center;

    padding: 5px;

    background: #ffffff;
}

/* Signature information */
.mp-signature-info {
    display: flex;
    align-items: center;
    gap: 6px;

    margin-top: 7px;

    font-size: 12px;
    line-height: 1.4;
    color: #198754;
}

.mp-signature-info i {
    font-size: 12px;
}

/* Change signature button */
.mp-change-signature {
    margin-top: 7px;
    padding: 4px 9px;
    font-size: 12px;
}

/* Add signature button */
.mp-add-signature {
    padding: 6px 12px;
    font-size: 13px;
}

/* Responsive preview */
@media (max-width: 576px) {

    .mp-signature-box {
        max-width: 100%;
    }

    .mp-signature-preview {
        width: 200px;
        height: 75px;
    }
}	

  	</style>
	</body>
</html>
