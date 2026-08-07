<?php
	// Server-side DataTables endpoint for the Registration & Result Manager.
	// Returns ONLY the requested page of rows (LIMIT/OFFSET) plus the total counts,
	// so the browser never receives the full dataset.  Read-only.
	include_once("../config/auth_ndtlis.php");
	include_once("../config/db_config.php");
	require_once(__DIR__."/manager_lib.php");
	header('Content-Type: application/json');

	$draw   = isset($_POST['draw']) ? (int)$_POST['draw'] : 0;
	$start  = isset($_POST['start']) ? max(0,(int)$_POST['start']) : 0;
	$length = isset($_POST['length']) ? (int)$_POST['length'] : 10;
	if($length <= 0 || $length > 200){ $length = 10; }   // guard (also caps "All")

	$req = array(
		'year'      => $_POST['year']      ?? '',
		'month'     => $_POST['month']     ?? '',
		'dzongkhag' => $_POST['dzongkhag'] ?? '',
		'facility'  => $_POST['facility']  ?? '',
		'search'    => $_POST['search']['value'] ?? '',
		'order_col' => $_POST['order'][0]['column'] ?? 1,
		'order_dir' => $_POST['order'][0]['dir'] ?? 'desc',
	);
	$session = array(
		'acl'     => $_SESSION['acl']     ?? 0,
		'usercat' => $_SESSION['usercat'] ?? 0,
		'users'   => $_SESSION['users']   ?? '',
	);

	list($from, $baseWhere, $searchWhere) = mpqms_manager_from_where($connection, $commondb, $session, $req);
	$fullWhere = $baseWhere . ($searchWhere !== '' ? " AND $searchWhere" : "");
	$order = mpqms_manager_order($req);

	// Counts
	list($recordsTotal)    = mysqli_fetch_row(mysqli_query($connection, "SELECT COUNT(*) $from WHERE $baseWhere"));
	$recordsFiltered = $recordsTotal;
	if($searchWhere !== ''){
		list($recordsFiltered) = mysqli_fetch_row(mysqli_query($connection, "SELECT COUNT(*) $from WHERE $fullWhere"));
	}

	// Page of rows only
	$sql = mpqms_manager_select()." $from WHERE $fullWhere $order LIMIT ".(int)$length." OFFSET ".(int)$start;
	$res = mysqli_query($connection, $sql);

	$data = array();
	if($res){
		while($row = mysqli_fetch_row($res)){
			$c = mpqms_manager_compute($connection, $commondb, $row, null);
			$rid = (int)$c['rid'];

			// RBAC action column: everyone may View; Administrator + RCDC/NDTL labs may Edit;
			// only the Administrator may Delete. BFDA/DRA (acl 7) sees View only (read-only).
			$mpAcl    = (int)$session['acl'];
			$mpCanEdit   = ($mpAcl == 1 || $mpAcl == 2);
			$mpCanDelete = ($mpAcl == 1);
			$str  = "<a href='view.php?rid=$rid' title='View'><i class='fas fa-eye text-primary'></i></a>&nbsp;";
			if($mpCanEdit){
				$str .= "<a href='registration.php?par=2&rid=$rid' title='Review / edit'><i class='far fa-edit'></i></a>&nbsp;";
			}
			if($mpCanDelete){
				$str .= "<a id='delete-report' data-id='$rid' href='javascript:void(0)' title='Delete'><i class='fas fa-trash-alt text-danger'></i></a>";
			}

			$data[] = array(
				"<span class='text-center'>".htmlspecialchars((string)$c['pclaim'])."</span>",
				htmlspecialchars((string)$c['dor']),
				htmlspecialchars((string)$c['sid']),
				htmlspecialchars((string)$c['cat']),
				htmlspecialchars((string)$c['site']),
				htmlspecialchars((string)$c['cby']),
				htmlspecialchars((string)$c['edl']),
				htmlspecialchars((string)$c['batch']),
				mpqms_status_span($c['acp']),
				"<a id='view-report' data-id='$rid' href='javascript:void(0)' title='Test status'>".mpqms_status_span($c['sts'])."</a>",
				mpqms_status_span($c['apv']),
				mpqms_status_span($c['frslt']),
				"<span class='text-nowrap'>$str</span>"
			);
		}
	}

	echo json_encode(array(
		'draw'            => $draw,
		'recordsTotal'    => (int)$recordsTotal,
		'recordsFiltered' => (int)$recordsFiltered,
		'data'            => $data
	));
?>
