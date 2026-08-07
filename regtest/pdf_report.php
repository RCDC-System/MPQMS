<?php
	include_once("../config/auth_ndtlis.php");
	if(!($_SESSION['acl']==1 || ($_SESSION['acl']==2 && $_SESSION["usercat"]==18) || $_SESSION['acl']==7)){ header("Location: manager.php"); exit; }
	include_once("../config/db_config.php");
	require_once(__DIR__."/report_lib.php");

	$regid = $_GET['rid'];
	mpqms_render_report($regid, $connection, $commondb, 'D');
	exit;
?>
