<?php
	// Duplicate batch-number lookup for the registration form (Req 3).
	// Read-only: reports whether the batch number already exists; never alters data.
	header('Content-type: application/json; charset=UTF-8');
	include_once("../config/auth_ndtlis.php");
	include_once("../config/db_config.php");

	$resp = array('exists' => false, 'count' => 0, 'samples' => '');
	$batch = trim($_GET['batch'] ?? '');
	$rid   = (int)($_GET['rid'] ?? 0);

	if($batch !== ''){
		$b = mysqli_real_escape_string($connection, $batch);
		$sql = "SELECT registrationID, sampleID FROM registrationtable WHERE batchNo='$b'";
		if($rid > 0){ $sql .= " AND registrationID <> '$rid'"; }   // exclude the record being edited
		$sql .= " ORDER BY registrationDate DESC";
		$r = mysqli_query($connection, $sql);
		$rows = array();
		while(list($id,$sid) = mysqli_fetch_row($r)){ $rows[] = array('rid' => (int)$id, 'sid' => $sid); }
		if(count($rows) > 0){
			$resp['exists']  = true;
			$resp['count']   = count($rows);
			$resp['records'] = array_slice($rows, 0, 10);   // earlier registrations to review
			// plain-text fallback for older callers
			$resp['samples'] = implode(', ', array_map(function($x){ return $x['sid']; }, array_slice($rows, 0, 5))) . (count($rows) > 5 ? ', &hellip;' : '');
		}
	}
	echo json_encode($resp);
?>
