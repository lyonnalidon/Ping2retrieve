<?php
require_once __DIR__ . '/../../authentication/db_con.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if (empty($_POST['item_id']) || empty($_POST['reason'])) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

$item_id     = (int)$_POST['item_id'];
$claimant_id = (int)$_SESSION['user_id'];
$reason      = $conn->real_escape_string($_POST['reason']);
$claim_status = 'pending';
// We no longer change the item's status on claim; only approval_status

// Start transaction
$conn->begin_transaction();

try {
    // Insert on claims table
    $stmt = $conn->prepare(
        "INSERT INTO claims (item_id, claimant_id, claim_date, status, reason) 
         VALUES (?, ?, NOW(), ?, ?)"
    );
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }
    $stmt->bind_param('iiss', $item_id, $claimant_id, $claim_status, $reason);
    if (!$stmt->execute()) {
        throw new Exception('Insert failed: ' . $stmt->error);
    }

    // Set item approval_status to pending so it is hidden from Recently Reported Items
    $update = $conn->prepare("UPDATE items SET approval_status = 'pending' WHERE id = ?");
    if (!$update) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }
    $update->bind_param('i', $item_id);
    if (!$update->execute()) {
        throw new Exception('Update failed: ' . $update->error);
    }

    $conn->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}