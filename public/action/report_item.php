<?php
// public/action/report_item.php
require_once __DIR__ . '/../../authentication/db_con.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Process form data
$item_name     = trim($_POST['item_name'] ?? '');
$item_category = trim($_POST['item_category'] ?? '');
$description   = trim($_POST['description'] ?? '');
$status        = trim($_POST['status'] ?? '');
$location      = trim($_POST['location'] ?? '');
$lost_date     = trim($_POST['lost_date'] ?? '');
$reporter_id   = $_SESSION['user_id'];

// Simple validation
if ($item_name === '' || $item_category === '' || $description === '' || $status === '' || $location === '' || $lost_date === '') {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit();
}

// Validate category
$allowed_categories = ['Electronics', 'Clothing', 'Accessories', 'Documents', 
                      'Jewelry', 'Books', 'Bags', 'Keys', 'Other'];
if (!in_array($item_category, $allowed_categories)) {
    echo json_encode(['success' => false, 'message' => 'Invalid category']);
    exit();
}

// Handle file upload
$image_path = null;
if (isset($_FILES['item_image']) && $_FILES['item_image']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = __DIR__ . '/../../public/assets/uploads/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_ext = strtolower(pathinfo($_FILES['item_image']['name'], PATHINFO_EXTENSION));
    $filename = 'item_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $file_ext;
    $target_file = $upload_dir . $filename;
    
    if (move_uploaded_file($_FILES['item_image']['tmp_name'], $target_file)) {
        $image_path = "assets/uploads/" . $filename;
    }
}

// Insert into ping2retrieve database
$sql = "INSERT INTO items (item_name, item_category, description, status, location, lost_date, image_path, reporter_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param('sssssssi', $item_name, $item_category, $description, $status, $location, $lost_date, $image_path, $reporter_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
}
?>