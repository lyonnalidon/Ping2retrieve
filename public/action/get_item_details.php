<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../authentication/db_con.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid item id']);
    exit();
}

$sql = "SELECT 
            i.id,
            i.item_name,
            i.item_category,
            i.description,
            i.status,
            i.location,
            i.lost_date,
            DATE_FORMAT(i.lost_date, '%M %e, %Y') AS formatted_date,
            i.image_path,
            i.approval_status,
            i.reporter_id,
            COALESCE(u.full_name, 'Admin') AS reporter_name,
            IFNULL(u.email, '') AS contact_info
        FROM items i
        LEFT JOIN users u ON i.reporter_id = u.id
        WHERE i.id = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    echo json_encode(['success' => false, 'message' => 'DB error: ' . $conn->error]);
    exit();
}

$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$item = $res->fetch_assoc();
$stmt->close();

if (!$item) {
    echo json_encode(['success' => false, 'message' => 'Item not found']);
    exit();
}

echo json_encode([
    'success' => true,
    'id' => (int)$item['id'],
    'item_name' => $item['item_name'],
    'item_category' => $item['item_category'],
    'description' => $item['description'],
    'status' => $item['status'],
    'location' => $item['location'],
    'lost_date' => $item['lost_date'],
    'formatted_date' => $item['formatted_date'],
    'image_path' => $item['image_path'],
    'approval_status' => $item['approval_status'],
    'reporter_id' => (int)$item['reporter_id'],
    'reporter_name' => $item['reporter_name'] ?: '',
    'contact_info' => $item['contact_info'] ?: ''
]);
?>