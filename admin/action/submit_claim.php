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
$item_status  = $conn->real_escape_string($_POST['item_status'] ?? 'claimed');

// Start transaction
$conn->begin_transaction();

try {
    // Check if the same claimant previously had a rejected claim for this item
    $prev = $conn->prepare("SELECT id FROM claims WHERE item_id = ? AND claimant_id = ? AND status = 'rejected' ORDER BY claim_date DESC LIMIT 1");
    if (!$prev) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }
    $prev->bind_param('ii', $item_id, $claimant_id);
    $prev->execute();
    $prevRes = $prev->get_result();
    $hadRejectedBefore = (bool)$prevRes->fetch_assoc();
    $prev->close();

    // If previously rejected by same user → auto-approve on re-claim
    $claim_status = $hadRejectedBefore ? 'approved' : 'pending';

    // Insert into claims table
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

    if ($claim_status === 'approved') {
        // Auto-approve: mark item as claimed and approved (hidden from public)
        $approved = 'approved';
        $claimed = 'claimed';
        $upd = $conn->prepare("UPDATE items SET status = ?, approval_status = ? WHERE id = ?");
        if (!$upd) throw new Exception('Prepare failed: ' . $conn->error);
        $upd->bind_param('ssi', $claimed, $approved, $item_id);
        if (!$upd->execute()) throw new Exception('Update failed: ' . $upd->error);
        $upd->close();
    } else {
        // Normal flow: set approval_status pending and keep submitted item_status
        $pending = 'pending';
        $updateApproval = $conn->prepare("UPDATE items SET approval_status = ? WHERE id = ?");
        if (!$updateApproval) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        $updateApproval->bind_param('si', $pending, $item_id);
        if (!$updateApproval->execute()) {
            throw new Exception('Update failed: ' . $updateApproval->error);
        }
        $updateApproval->close();

        $update = $conn->prepare("UPDATE items SET status = ? WHERE id = ?");
        if (!$update) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        $update->bind_param('si', $item_status, $item_id);
        if (!$update->execute()) {
            throw new Exception('Update failed: ' . $update->error);
        }
        $update->close();
    }

    $conn->commit();
    echo json_encode(['success' => true, 'autoApproved' => $claim_status === 'approved']);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
