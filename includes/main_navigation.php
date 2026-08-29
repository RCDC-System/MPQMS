<?php
	// Highlight the menu entry for the page being viewed.
	$mpPage = basename($_SERVER['PHP_SELF']);
	$mpActive = function($pages) use ($mpPage){ return in_array($mpPage, (array)$pages) ? "active" : ""; };
	$mpReportPages = array('raw_data.php', 'test_chart1.php', 'compliance_chart1.php', 'test_table.php');
	$mpSettingPages = array('formulation.php', 'parameter.php', 'category.php', 'edl.php', 'manufacturer.php', 'mah.php');
?>
  <!-- Main Sidebar Container -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="../dashboard/dashboard.php" class="brand-link">
      <img src="../dist/img/NDTLIS_LOGO.png" alt="MPQMS" class="brand-image img-circle elevation-3" style="opacity: .9">
      <span class="brand-text">MPQMS
        <span class="nt-brand-sub">Product Quality Monitoring</span>
      </span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
      <!-- Sidebar Menu -->
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
          <li class="nav-header">NAVIGATION</li>
          <li class="nav-item">
          <!--  <a href="/COMMONNEW/dashboard/dashboard.php" class="nav-link">  -->
            <a href="../dashboard/dashboard.php" class="nav-link">
              <i class="nav-icon fas fa-home" aria-hidden="true"></i>
              <p>RCDC Home</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="../dashboard/dashboard.php" class="nav-link <?=$mpActive('dashboard.php');?>">
              <i class="nav-icon fas fa-tachometer-alt"></i>
              <p>Dashboard</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="../regtest/manager.php" class="nav-link <?=$mpActive(array('manager.php', 'registration.php', 'view.php', 'result.php'));?>">
              <i class="nav-icon fas fa-flask"></i>
              <p>Registration &amp; Result</p>
            </a>
          </li>
          <?php if(($_SESSION['acl']==1) || ($_SESSION['acl']==2 && $_SESSION["usercat"]==18)) { ?>
          <li class="nav-item <?=$mpActive($mpReportPages) ? 'menu-open' : '';?>">
            <a href="#" class="nav-link">
              <i class="nav-icon fas fa-chart-line"></i>
              <p>
                Reports
                <i class="fas fa-angle-left right"></i>
              </p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="../reports/raw_data.php" class="nav-link <?=$mpActive('raw_data.php');?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>Raw Data</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="../reports/test_chart1.php" class="nav-link <?=$mpActive(array('test_chart1.php', 'test_table.php'));?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>Total Test</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="../reports/compliance_chart1.php" class="nav-link <?=$mpActive('compliance_chart1.php');?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>Test Compliance</p>
                </a>
              </li>
            </ul>
          </li>
          <?php } ?>
          <li class="nav-item <?=$mpActive($mpSettingPages) ? 'menu-open' : '';?>">
            <a href="#" class="nav-link">
              <i class="nav-icon fas fa-cog"></i>
              <p>
                Settings
                <i class="fas fa-angle-left right"></i>
              </p>
            </a>
            <ul class="nav nav-treeview">
              <?php if(($_SESSION['acl']==1) || ($_SESSION['acl']==2 && $_SESSION["usercat"]==18)) { ?>
              <li class="nav-item">
                <a href="../settings/formulation.php" class="nav-link <?=$mpActive('formulation.php');?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>Formulation</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="../settings/parameter.php" class="nav-link <?=$mpActive('parameter.php');?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>Parameter</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="../settings/category.php" class="nav-link <?=$mpActive('category.php');?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>Category</p>
                </a>
              </li>
              <?php if($_SESSION['acl']==1){ /* EDL / NEML (Medical Product List) management is Administrator-only */ ?>
              <li class="nav-item">
                <a href="../settings/edl.php" class="nav-link <?=$mpActive('edl.php');?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>EDL</p>
                </a>
              </li>
              <?php } ?>
              <?php } ?>
              <li class="nav-item">
                <a href="../settings/manufacturer.php" class="nav-link <?=$mpActive('manufacturer.php');?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>Manufacturer</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="../settings/mah.php" class="nav-link <?=$mpActive('mah.php');?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>MAH</p>
                </a>
              </li>
            </ul>
          </li>
          <?php if($_SESSION['acl']==1){ ?>
          <li class="nav-item">
            <a href="../settings/users.php" class="nav-link <?=$mpActive('users.php');?>">
              <i class="nav-icon fas fa-users-cog"></i>
              <p>User Management</p>
            </a>
          </li>
          <?php } ?>
          <li class="nav-item">
            <a href="../login/signout.php" class="nav-link">
              <i class="nav-icon fas fa-sign-out-alt"></i>
              <p>Signout</p>
            </a>
          </li>
        </ul>
      </nav>
      <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
  </aside>
