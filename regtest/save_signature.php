<?php
// save_signature.php
header('Content-Type: application/json; charset=utf-8');
include_once("../config/auth_ndtlis.php");
include_once("../config/db_config.php");

$response = ['status' => 'error', 'message' => 'Invalid input'];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $regid       = isset($_POST['regid']) ? (int)$_POST['regid'] : 0;
    $method      = $_POST['sig_method'] ?? '';
    $signer_name = trim($_POST['signer_name'] ?? '');
    $sig_date    = $_POST['sig_date'] ?? date('Y-m-d H:i:s');

    if ($regid <= 0) {
        throw new Exception('Missing or invalid Registration ID');
    }
    if ($signer_name === '') {
        throw new Exception('Signer name is required');
    }
    if (!in_array($method, ['draw', 'upload'])) {
        throw new Exception('Invalid signature method');
    }

    $signature_data = null;

    if ($method === 'draw') {
        $raw = $_POST['signature_data'] ?? '';
        if (strpos($raw, 'data:image/png;base64,') !== 0) {
            throw new Exception('Invalid signature data (draw)');
        }
        // Optional: strip the header and store pure base64, or keep the data URI
        $signature_data = $raw;   // keep full data URI so <img src="..."> works
    } else {
        if (empty($_FILES['sig_image']['tmp_name'])) {
            throw new Exception('No image uploaded');
        }
        $file = $_FILES['sig_image'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Upload error code: ' . $file['error']);
        }
        if ($file['size'] > 2 * 1024 * 1024) {
            throw new Exception('Image larger than 2 MB');
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mime, ['image/png', 'image/jpeg', 'image/gif'])) {
            throw new Exception('Only PNG / JPG / GIF allowed');
        }
        $signature_data = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($file['tmp_name']));
    }

    if (empty($signature_data)) {
        throw new Exception('Empty signature data');
    }

    // Apply the SAME signature to EVERY result row of this registration
    // (one signature for the whole report)
    $stmt = $connection->prepare(
        "UPDATE labresulttable 
         SET digital_signature = ?, 
             signature_type = ?, 
             signature_date = ?, 
             signed_by = ? 
         WHERE registrationID = ?"
    );
    $stmt->bind_param('ssssi', $signature_data, $method, $sig_date, $signer_name, $regid);

    if (!$stmt->execute()) {
        throw new Exception('Database update failed: ' . $stmt->error);
    }

    $response = [
        'status'  => 'success',
        'message' => 'Signature saved successfully for the whole report'
    ];

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
exit;