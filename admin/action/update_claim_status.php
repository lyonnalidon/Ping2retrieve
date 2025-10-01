<?php
header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../../authentication/db_con.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

$claimId = isset($data['claim_id']) ? (int)$data['claim_id'] : 0;
$newStatus = isset($data['status']) ? trim($data['status']) : '';

if ($claimId <= 0 || ($newStatus !== 'approved' && $newStatus !== 'rejected' && $newStatus !== 'pending')) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$conn->begin_transaction();
try {
    // Get claim → item and item status
    $get = $conn->prepare('SELECT c.item_id, i.status AS item_status FROM claims c INNER JOIN items i ON c.item_id = i.id WHERE c.id = ? LIMIT 1');
    if (!$get) throw new Exception('DB error: ' . $conn->error);
    $get->bind_param('i', $claimId);
    $get->execute();
    $res = $get->get_result();
    $claim = $res->fetch_assoc();
    $get->close();
    if (!$claim) throw new Exception('Claim not found');

    $itemId = (int)$claim['item_id'];
    $itemStatus = $claim['item_status']; // 'lost' | 'found' | others

    // Update claim status
    $upd = $conn->prepare('UPDATE claims SET status = ? WHERE id = ?');
    if (!$upd) throw new Exception('DB error: ' . $conn->error);
    $upd->bind_param('si', $newStatus, $claimId);
    if (!$upd->execute()) throw new Exception('Update failed: ' . $upd->error);
    $upd->close();

    // Reflect on items table for visibility and item life-cycle
    if ($newStatus === 'approved') {
        // When approved, mark item as claimed and hide (approval_status = 'approved')
        $itemUpd = $conn->prepare("UPDATE items SET status = 'claimed', approval_status = 'approved' WHERE id = ?");
    } elseif ($newStatus === 'rejected') {
        // Rejected should reappear: clear approval flag back to 'none'
        $itemUpd = $conn->prepare("UPDATE items SET approval_status = 'none' WHERE id = ?");
    } else { // pending
        // Pending hides the item from public listing
        $itemUpd = $conn->prepare("UPDATE items SET approval_status = 'pending' WHERE id = ?");
    }

    if (!$itemUpd) throw new Exception('DB error: ' . $conn->error);
    $itemUpd->bind_param('i', $itemId);
    if (!$itemUpd->execute()) throw new Exception('Item update failed: ' . $itemUpd->error);
    $itemUpd->close();

    $conn->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>


