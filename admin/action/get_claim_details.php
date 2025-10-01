<?php
header('Content-Type: application/json');
require_once '../../authentication/db_con.php';

$item_id = isset($_GET['item_id']) ? (int)$_GET['item_id'] : 0;
if ($item_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid item id']);
    exit;
}

$sql = "SELECT 
            c.id AS claim_id,
            c.item_id,
            c.claimant_id,
            c.claim_date,
            COALESCE(c.status, 'pending') AS claim_status,
            c.reason,
            u.full_name AS claimant_name,
            u.email AS claimant_email
        FROM claims c
        INNER JOIN users u ON c.claimant_id = u.id
        WHERE c.item_id = ?
        ORDER BY c.claim_date DESC
        LIMIT 1";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    echo json_encode(['success' => false, 'message' => 'DB error: ' . $conn->error]);
    exit;
}

$stmt->bind_param('i', $item_id);
$stmt->execute();
$res = $stmt->get_result();
$claim = $res->fetch_assoc();
$stmt->close();

if (!$claim) {
    echo json_encode(['success' => false, 'message' => 'No claim found for this item']);
    exit;
}

echo json_encode([
    'success' => true,
    'claim' => [
        'claim_id' => (int)$claim['claim_id'],
        'item_id' => (int)$claim['item_id'],
        'claimant_id' => (int)$claim['claimant_id'],
        'claim_date' => $claim['claim_date'],
        'claim_status' => $claim['claim_status'],
        'reason' => $claim['reason'],
        'claimant_name' => $claim['claimant_name'],
        'claimant_email' => $claim['claimant_email']
    ]
]);
?>
