<?php
header('Content-Type: application/json');
session_start();
require_once '../../authentication/db_con.php';

// Require admin login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Collect and validate inputs
$item_name      = isset($_POST['item_name']) ? trim($_POST['item_name']) : '';
$item_category  = isset($_POST['item_category']) ? trim($_POST['item_category']) : '';
$description    = isset($_POST['description']) ? trim($_POST['description']) : '';
$status         = isset($_POST['status']) ? trim($_POST['status']) : '';
$location       = isset($_POST['location']) ? trim($_POST['location']) : '';
$lost_date      = isset($_POST['lost_date']) ? trim($_POST['lost_date']) : '';
$reporter_id    = isset($_POST['reporter_id']) ? (int)$_POST['reporter_id'] : 0; // admin id
$admin_name     = isset($_SESSION['admin_name']) ? trim($_SESSION['admin_name']) : '';

if ($item_name === '' || $item_category === '' || $description === '' || ($status !== 'lost' && $status !== 'found') || $location === '' || $lost_date === '' || $reporter_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid or incomplete form data']);
    exit;
}

// Handle file upload (optional)
$image_path = '';
if (!empty($_FILES['item_image']['name']) && $_FILES['item_image']['error'] === UPLOAD_ERR_OK) {
    $uploadDirRelative = 'public/assets/uploads/';
    $uploadDirFs = realpath(__DIR__ . '/../../') . DIRECTORY_SEPARATOR . $uploadDirRelative;
    if (!is_dir($uploadDirFs)) {
        @mkdir($uploadDirFs, 0775, true);
    }

    $originalName = basename($_FILES['item_image']['name']);
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Invalid image type']);
        exit;
    }

    $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
    $filename = $safeBase . '_' . time() . '.' . $ext;
    $targetFs = $uploadDirFs . $filename;

    if (!move_uploaded_file($_FILES['item_image']['tmp_name'], $targetFs)) {
        echo json_encode(['success' => false, 'message' => 'Failed to upload image']);
        exit;
    }

    // Store path relative to project root for portability
    $image_path = $uploadDirRelative . $filename;
}

// Insert into items with reporter snapshot (name/type)
$sql = "INSERT INTO items (
            item_name, item_category, description, status, location, lost_date, image_path,
            reporter_id, reporter_name, reporter_type, approval_status, created_at
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, 'admin', 'pending', NOW()
        )";
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    echo json_encode(['success' => false, 'message' => 'DB error: ' . $conn->error]);
    exit;
}

$stmt->bind_param('sssssssis', $item_name, $item_category, $description, $status, $location, $lost_date, $image_path, $reporter_id, $admin_name);
if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Insert failed: ' . $stmt->error]);
    $stmt->close();
    exit;
}

$stmt->close();

echo json_encode(['success' => true, 'item_id' => $conn->insert_id]);
?>