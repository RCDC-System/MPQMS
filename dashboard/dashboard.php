<?php
	include_once("../config/auth_ndtlis.php");
	include_once("../config/db_config.php");
	// SECURITY (privilege-escalation fix): the login handoff arrives as ?par=base64(acl:cat:unit).
	// Trusting it let any signed-in user forge their own role (e.g. ?par of "1:1:1" => Administrator).
	// The client value is now ignored; the effective role is re-derived straight from the shared
	// portal access table for the authenticated user (system_id 9 = MPQMS) on every dashboard load,
	// so $_SESSION['acl'/'usercat'/'unitacc'] are always authoritative and cannot be tampered with.
	if(!empty($_SESSION['users'])){
		$mpUser = mysqli_real_escape_string($commondb, $_SESSION['users']);
		$mpAcc  = mysqli_query($commondb, "SELECT access_level, user_category, unit_access FROM user_system_access_table WHERE username='$mpUser' AND system_id IN (9) LIMIT 1");
		if($mpAcc && ($mpRow = mysqli_fetch_row($mpAcc))){
			$_SESSION['acl']     = $mpRow[0];
			$_SESSION['usercat'] = $mpRow[1];
			$_SESSION['unitacc'] = $mpRow[2];
		}
	}
?>
<?php include_once("../includes/header.php"); ?>
	<!-- CSS -->
	<?php include_once("../includes/css-jquery.php"); ?>
	<!-- Highcharts -->
	<?php include_once("../includes/highcharts.php"); ?>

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
						<h1 class="m-0">Dashboard</h1>
					  </div>
					  <div class="col-sm-6">
						<ol class="breadcrumb float-sm-right">
						  <li class="breadcrumb-item active">Dashboard</li>
						</ol>
					  </div>
					</div>
				  </div>
				</div>
			<?php
				$year = date("Y");
				list($tottst) = mysqli_fetch_row(mysqli_query($connection,"SELECT COUNT(*) FROM registrationtable rt,finalresulttable ft WHERE rt.registrationID=ft.registrationID AND ft.result IN('Complies','Does not comply','Inconclusive') AND YEAR(rt.registrationDate)='$year'"));
				list($samrej) = mysqli_fetch_row(mysqli_query($connection,"SELECT COUNT(*) FROM registrationtable rt,samplestatustable st WHERE rt.registrationID=st.registrationID AND st.status='Rejected' AND YEAR(rt.registrationDate)='$year'"));
				list($tstpnd) = mysqli_fetch_row(mysqli_query($connection,"SELECT COUNT(*) FROM registrationtable rt,labresulttable lt WHERE rt.registrationID=lt.registrationID AND lt.result NOT IN('Complies','Does not comply','Inconclusive') AND YEAR(rt.registrationDate)='$year' AND rt.labID = 1"));
				list($apvpnd) = mysqli_fetch_row(mysqli_query($connection,"SELECT COUNT(*) FROM registrationtable rt,labresulttable lt WHERE rt.registrationID=lt.registrationID AND lt.approval='Pending' AND YEAR(rt.registrationDate)='$year'"));
				// Req 9: total tests conducted + compliance breakdown (current year, by final result)
				list($totcond)  = mysqli_fetch_row(mysqli_query($connection,"SELECT COUNT(*) FROM registrationtable rt,finalresulttable ft WHERE rt.registrationID=ft.registrationID AND YEAR(rt.registrationDate)='$year'"));
				list($totcomp)  = mysqli_fetch_row(mysqli_query($connection,"SELECT COUNT(*) FROM registrationtable rt,finalresulttable ft WHERE rt.registrationID=ft.registrationID AND ft.result='Complies' AND YEAR(rt.registrationDate)='$year'"));
				list($totncomp) = mysqli_fetch_row(mysqli_query($connection,"SELECT COUNT(*) FROM registrationtable rt,finalresulttable ft WHERE rt.registrationID=ft.registrationID AND ft.result='Does not comply' AND YEAR(rt.registrationDate)='$year'"));
				// Req 8: total pending individual test parameters (current year)
				list($pndparam) = mysqli_fetch_row(mysqli_query($connection,"SELECT COUNT(*) FROM registrationtable rt,labresulttable lt WHERE rt.registrationID=lt.registrationID AND lt.result NOT IN('Complies','Does not comply','Inconclusive') AND YEAR(rt.registrationDate)='$year'"));
			?>

				<section class="content">
	      			<div class="container-fluid">
	       			 	<div class="row">
				          <div class="col-lg-3 col-6">
				            <div class="small-box bg-success">
				              <div class="inner">
				                <b>Samples Tested</b>
				                <p><?=$tottst;?></p>
				              </div>
				              <div class="icon">
				                <i class="fas fa-vials"></i>
				              </div>
				            </div>
				          </div>
				          <div class="col-lg-3 col-6">
				            <div class="small-box bg-info">
				              <div class="inner">
				                <b>Test Pending</b>
				                <p><?=$tstpnd;?></p>
				              </div>
				              <div class="icon">
				                <i class="fas fa-hourglass-half"></i>
				              </div>
				            </div>
				          </div>
				          <div class="col-lg-3 col-6">
				            <div class="small-box bg-warning">
				              <div class="inner">
				                <b>Verification Pending</b>
				                <p><?=$apvpnd;?></p>
				              </div>
				              <div class="icon">
				                <i class="fas fa-user-shield"></i>
				              </div>
				            </div>
				          </div>
				           <div class="col-lg-3 col-6">
				            <div class="small-box bg-danger">
				              <div class="inner">
				                <b>Samples Rejected</b>
				                <p><?=$samrej;?></p>
				              </div>
				              <div class="icon">
				                <i class="fas fa-times-circle"></i>
				              </div>
				            </div>
				          </div>
			        	</div>
			      	</div>
			    </section>
			    <section class="content">
	      			<div class="container-fluid">
	       			 	<div class="row">
				          <div class="col-lg-3 col-6">
				            <div class="small-box bg-secondary">
				              <div class="inner">
				                <b>Total Tests Conducted</b>
				                <p><?=$totcond;?></p>
				              </div>
				              <div class="icon">
				                <i class="fas fa-clipboard-check"></i>
				              </div>
				            </div>
				          </div>
				          <div class="col-lg-3 col-6">
				            <div class="small-box bg-success">
				              <div class="inner">
				                <b>Complies</b>
				                <p><?=$totcomp;?></p>
				              </div>
				              <div class="icon">
				                <i class="fas fa-check-circle"></i>
				              </div>
				            </div>
				          </div>
				          <div class="col-lg-3 col-6">
				            <div class="small-box bg-danger">
				              <div class="inner">
				                <b>Non-Complies</b>
				                <p><?=$totncomp;?></p>
				              </div>
				              <div class="icon">
				                <i class="fas fa-ban"></i>
				              </div>
				            </div>
				          </div>
				          <div class="col-lg-3 col-6">
				            <div class="small-box bg-warning">
				              <div class="inner">
				                <b>Pending Test Parameters</b>
				                <p><?=$pndparam;?></p>
				              </div>
				              <div class="icon">
				                <i class="fas fa-flask"></i>
				              </div>
				            </div>
				          </div>
			        	</div>
			      	</div>
			    </section>
			    <section class="content">
					<div class="container-fluid">
						<div class="card card-outline card-info">
							<div class="card-header">
								<h3 class="card-title"><i class="fas fa-chart-bar text-info"></i> &nbsp;<b>Monthly Testing Status</b> — approved tests by parameter, <?=$year;?></h3>
								<div class="card-tools">
								  <button type="button" class="btn btn-tool" data-card-widget="collapse" title="Collapse">
									<i class="fas fa-minus"></i>
								  </button>
								</div>
							</div>
							<div class="card-body">
							<?php
								$month = $monthName = array();
								$ass = $wgt = $din = $dss = $fri = $idt = $stt = $ucn = $uwg = array();
								for($i=1;$i<date("m");$i++){
									$month[] = $i;
									$monthName[] = date("F", mktime(0, 0, 0, $i, 1));
								}
								for($j=0;$j<count($month);$j++){
									$ass[] = mysqli_fetch_row(mysqli_query($connection,"SELECT COUNT(*) FROM registrationtable rt,labresulttable lt WHERE rt.registrationID=lt.registrationID AND lt.approval='Approved' AND MONTH(rt.registrationDate)='$month[$j]' AND lt.parameterID='1' AND YEAR(rt.registrationDate)='$year'"));
									$wgt[] = mysqli_fetch_row(mysqli_query($connection,"SELECT COUNT(*) FROM registrationtable rt,labresulttable lt WHERE rt.registrationID=lt.registrationID AND lt.approval='Approved' AND MONTH(rt.registrationDate)='$month[$j]' AND lt.parameterID='3' AND YEAR(rt.registrationDate)='$year'"));
									$din[] = mysqli_fetch_row(mysqli_query($connection,"SELECT COUNT(*) FROM registrationtable rt,labresulttable lt WHERE rt.registrationID=lt.registrationID AND lt.approval='Approved' AND MONTH(rt.registrationDate)='$month[$j]' AND lt.parameterID='5' AND YEAR(rt.registrationDate)='$year'"));
									$dss[] = mysqli_fetch_row(mysqli_query($connection,"SELECT COUNT(*) FROM registrationtable rt,labresulttable lt WHERE rt.registrationID=lt.registrationID AND lt.approval='Approved' AND MONTH(rt.registrationDate)='$month[$j]' AND lt.parameterID='6' AND YEAR(rt.registrationDate)='$year'"));
									$fri[] = mysqli_fetch_row(mysqli_query($connection,"SELECT COUNT(*) FROM registrationtable rt,labresulttable lt WHERE rt.registrationID=lt.registrationID AND lt.approval='Approved' AND MONTH(rt.registrationDate)='$month[$j]' AND lt.parameterID='8' AND YEAR(rt.registrationDate)='$year'"));
									$idt[] = mysqli_fetch_row(mysqli_query($connection,"SELECT COUNT(*) FROM registrationtable rt,labresulttable lt WHERE rt.registrationID=lt.registrationID AND lt.approval='Approved' AND MONTH(rt.registrationDate)='$month[$j]' AND lt.parameterID='9' AND YEAR(rt.registrationDate)='$year'"));
									$stt[] = mysqli_fetch_row(mysqli_query($connection,"SELECT COUNT(*) FROM registrationtable rt,labresulttable lt WHERE rt.registrationID=lt.registrationID AND lt.approval='Approved' AND MONTH(rt.registrationDate)='$month[$j]' AND lt.parameterID='15' AND YEAR(rt.registrationDate)='$year'"));
									$ucn[] = mysqli_fetch_row(mysqli_query($connection,"SELECT COUNT(*) FROM registrationtable rt,labresulttable lt WHERE rt.registrationID=lt.registrationID AND lt.approval='Approved' AND MONTH(rt.registrationDate)='$month[$j]' AND lt.parameterID='17' AND YEAR(rt.registrationDate)='$year'"));
									$uwg[] = mysqli_fetch_row(mysqli_query($connection,"SELECT COUNT(*) FROM registrationtable rt,labresulttable lt WHERE rt.registrationID=lt.registrationID AND lt.approval='Approved' AND MONTH(rt.registrationDate)='$month[$j]' AND lt.parameterID='19' AND YEAR(rt.registrationDate)='$year'"));
								}

								$datacat = json_encode($monthName,JSON_NUMERIC_CHECK);
								$dataass = json_encode($ass,JSON_NUMERIC_CHECK);
								$datawgt = json_encode($wgt,JSON_NUMERIC_CHECK);
								$datadin = json_encode($din,JSON_NUMERIC_CHECK);
								$datadss = json_encode($dss,JSON_NUMERIC_CHECK);
								$datafri = json_encode($fri,JSON_NUMERIC_CHECK);
								$dataidt = json_encode($idt,JSON_NUMERIC_CHECK);
								$datastt = json_encode($stt,JSON_NUMERIC_CHECK);
								$dataucn = json_encode($ucn,JSON_NUMERIC_CHECK);
								$datauwg = json_encode($uwg,JSON_NUMERIC_CHECK);

								echo("<div id='container' style='height:380px;'></div>");
								include("../reports/test_chart2.php");
							?>
							</div>
						</div>
					</div>
				</section>

			    <!-- ============================================================= -->
			    <!-- Analytics & Quality Insights  (ADDITIVE — independent section) -->
			    <!-- Everything above is untouched; this block only adds new charts. -->
			    <!-- ============================================================= -->
			    <section class="content">
					<div class="container-fluid">
						<!-- Section header: title + shared Year selector (drives all three charts, unchanged) -->
						<div class="d-flex justify-content-between align-items-center flex-wrap mb-2">
							<h5 class="mb-2 mb-sm-0"><i class="fas fa-chart-pie text-primary"></i> &nbsp;<b>Analytics &amp; Quality Insights</b></h5>
							<div class="d-flex align-items-center">
								<label for="mpAnYear" class="mb-0 mr-2"><b>Year</b></label>
								<select id="mpAnYear" class="form-control form-control-sm" style="width:auto;min-width:110px;">
								<?php
									// Year list generated dynamically from the data; default = current year.
									$mpCur   = (int)date('Y');
									$mpYears = array();
									$mpYq = mysqli_query($connection,"SELECT DISTINCT YEAR(registrationDate) AS y FROM registrationtable ORDER BY y DESC");
									if($mpYq){ while($mpr = mysqli_fetch_row($mpYq)){ $mpYears[] = (int)$mpr[0]; } }
									if(!in_array($mpCur, $mpYears, true)){ array_unshift($mpYears, $mpCur); }
									foreach($mpYears as $mpY){
										$mpSel = ($mpY === $mpCur) ? 'selected' : '';
										echo "<option value='".$mpY."' ".$mpSel.">".$mpY."</option>";
									}
								?>
								</select>
							</div>
						</div>

						<!-- Each chart now lives in its own independent professional card -->
						<div class="row">
							<!-- Card 1: Quality Outcome (doughnut) -->
							<div class="col-lg-5 col-12 d-flex">
								<div class="card card-outline card-primary w-100">
									<div class="card-header">
										<h3 class="card-title"><i class="fas fa-chart-pie text-primary"></i> &nbsp;<b>Quality Outcome</b> <small class="text-muted">(Selected Year)</small></h3>
									</div>
									<div class="card-body">
										<div class="mp-an-card">
											<div class="mp-an-loading text-center py-5"><i class="fas fa-spinner fa-spin fa-2x text-muted"></i></div>
											<div class="mp-an-msg text-center text-muted py-5" style="display:none;"></div>
											<div id="mpChartDough" class="mp-an-chart" style="min-height:340px;display:none;"></div>
										</div>
									</div>
								</div>
							</div>
							<!-- Card 2: Samples Tested by Formulation (horizontal bar) -->
							<div class="col-lg-7 col-12 d-flex">
								<div class="card card-outline card-info w-100">
									<div class="card-header">
										<h3 class="card-title"><i class="fas fa-chart-bar text-info"></i> &nbsp;<b>Samples Tested by Formulation</b> <small class="text-muted">(Selected Year)</small></h3>
									</div>
									<div class="card-body">
										<div class="mp-an-card">
											<div class="mp-an-loading text-center py-5"><i class="fas fa-spinner fa-spin fa-2x text-muted"></i></div>
											<div class="mp-an-msg text-center text-muted py-5" style="display:none;"></div>
											<div id="mpChartForm" class="mp-an-chart" style="min-height:340px;display:none;"></div>
										</div>
									</div>
								</div>
							</div>
							<!-- Card 3: Quality Trend by Year (full-width stacked column) -->
							<div class="col-12">
								<div class="card card-outline card-success">
									<div class="card-header">
										<h3 class="card-title"><i class="fas fa-chart-line text-success"></i> &nbsp;<b>Quality Trend by Year</b> <small class="text-muted">(Complies vs Non-Complies)</small></h3>
									</div>
									<div class="card-body">
										<div class="mp-an-card">
											<div class="mp-an-loading text-center py-5"><i class="fas fa-spinner fa-spin fa-2x text-muted"></i></div>
											<div class="mp-an-msg text-center text-muted py-5" style="display:none;"></div>
											<div id="mpChartTrend" class="mp-an-chart" style="min-height:360px;display:none;"></div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				    </section>

			    <script>
			    (function($){
			        // Self-contained Analytics loader — does not touch any existing dashboard JS.
			        var IDS = ['mpChartDough','mpChartForm','mpChartTrend'];

			        function card(id){ return $('#'+id).closest('.mp-an-card'); }
			        // states: 'loading' | 'chart' | 'msg'
			        function setState(id, state, text){
			            var c = card(id);
			            c.find('.mp-an-loading').toggle(state === 'loading');
			            c.find('.mp-an-msg').toggle(state === 'msg').text(text || '');
			            c.find('.mp-an-chart').css('display', state === 'chart' ? 'block' : 'none');
			        }
			        function allState(state, text){ IDS.forEach(function(id){ setState(id, state, text); }); }

			        function renderDoughnut(d){
			            if(!d || !d.total){ setState('mpChartDough','msg','No Data Available'); return; }
			            setState('mpChartDough','chart');
			            Highcharts.chart('mpChartDough', {
			                chart:{ type:'pie' },
			                title:{ text:null },
			                credits:{ enabled:false },
			                tooltip:{ pointFormat:'<b>{point.y}</b> ({point.percentage:.1f}%)' },
			                legend:{ enabled:true },
			                plotOptions:{ pie:{ innerSize:'65%', dataLabels:{ enabled:true, format:'{point.name}: {point.percentage:.1f}%' }, showInLegend:true } },
			                exporting:{ enabled:true },
			                series:[{ name:'Samples', colorByPoint:true, data:[
			                    { name:'Complies',     y:d.complies,    color:'#28a745' },
			                    { name:'Non-Complies', y:d.noncomplies, color:'#dc3545' }
			                ]}],
			                subtitle:{ useHTML:true, floating:true, verticalAlign:'middle', y:6,
			                    text:'<div style="text-align:center;line-height:1.1"><div style="font-size:26px;font-weight:700">'+d.total+'</div><div style="font-size:12px;color:#6c757d">Total Tested</div></div>' }
			            });
			        }

			        function renderFormulation(f){
			            if(!f || !f.names || !f.names.length){ setState('mpChartForm','msg','No Data Available'); return; }
			            setState('mpChartForm','chart');
			            // Server sends highest->lowest; reverse so the tallest bar sits at the TOP.
			            var names  = f.names.slice().reverse();
			            var counts = f.counts.slice().reverse();
			            Highcharts.chart('mpChartForm', {
			                chart:{ type:'bar', height: Math.max(340, names.length * 34 + 70) },
			                title:{ text:null },
			                credits:{ enabled:false },
			                xAxis:{ categories:names, title:{ text:null } },
			                yAxis:{ min:0, allowDecimals:false, title:{ text:'Samples Tested' } },
			                tooltip:{ pointFormat:'<b>{point.y}</b> samples tested' },
			                legend:{ enabled:false },
			                plotOptions:{ bar:{ dataLabels:{ enabled:true }, color:'#17a2b8' } },
			                exporting:{ enabled:true },
			                series:[{ name:'Samples Tested', data:counts }]
			            });
			        }

			        function renderTrend(t){
			            if(!t || !t.years || !t.years.length){ setState('mpChartTrend','msg','No Data Available'); return; }
			            setState('mpChartTrend','chart');
			            Highcharts.chart('mpChartTrend', {
			                chart:{ type:'column' },
			                title:{ text:null },
			                credits:{ enabled:false },
			                xAxis:{ categories:t.years },
			                yAxis:{ min:0, allowDecimals:false, title:{ text:'Samples' }, stackLabels:{ enabled:true } },
			                tooltip:{ shared:true },
			                legend:{ enabled:true },
			                plotOptions:{ column:{ stacking:'normal' } },
			                exporting:{ enabled:true },
			                series:[
			                    { name:'Complies',     data:t.complies,    color:'#28a745' },
			                    { name:'Non-Complies', data:t.noncomplies, color:'#dc3545' }
			                ]
			            });
			        }

			        function load(year){
			            allState('loading');
			            $.ajax({ url:'analytics_data.php', data:{ year:year, ajax:1 }, dataType:'json', timeout:20000 })
			                .done(function(res){
			                    if(!res || res.status !== 'success'){ allState('msg','Unable to load analytics.'); return; }
			                    renderDoughnut(res.doughnut);
			                    renderFormulation(res.formulation);
			                    renderTrend(res.trend);
			                })
			                .fail(function(){ allState('msg','Unable to load analytics.'); });
			        }

			        $(function(){
			            $('#mpAnYear').on('change', function(){ load($(this).val()); });
			            load($('#mpAnYear').val());   // initial load (default = current year)
			        });
			    })(jQuery);
			    </script>

			   </div>
			<?php include_once("../includes/footer.php"); ?>
		</div>
	</body>
</html>
