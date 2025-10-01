<?php
session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
    header('Location: ../authentication/signin.php');
    exit;
}

require_once __DIR__ . '/../authentication/db_con.php';

$current_user_id = (int)$_SESSION['user_id'];

$claims_sql = "SELECT 
    c.id AS claim_id,
    c.item_id,
    c.claim_date,
    COALESCE(c.status, 'pending') AS claim_status,
    c.reason,
    i.item_name,
    i.item_category,
    i.location,
    i.image_path,
    DATE_FORMAT(i.lost_date, '%M %e, %Y') AS item_date,
    i.status AS item_status
    FROM claims c
    INNER JOIN items i ON c.item_id = i.id
    WHERE c.claimant_id = ?
    ORDER BY c.claim_date DESC";

$stmt = $conn->prepare($claims_sql);
if ($stmt === false) {
    die('Error preparing query: ' . $conn->error);
}
$stmt->bind_param('i', $current_user_id);
$stmt->execute();
$res = $stmt->get_result();
$claims = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Claims - Ping2Retrieve</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f5f7fb; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .navbar { background: linear-gradient(135deg, #4361ee, #3f37c9); box-shadow: 0 2px 10px rgba(0,0,0,0.1); padding: 15px 0; }
        .section-title { position:relative; padding-bottom:10px; margin:25px 0; color:#4361ee; }
        .section-title:after { content:''; position:absolute; bottom:0; left:0; width:60px; height:4px; background:#f72585; border-radius:2px; }
        .card { border:none; border-radius:12px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.08); transition: transform .3s ease, box-shadow .3s ease; height:100%; }
        .card:hover { transform: translateY(-5px); box-shadow:0 6px 20px rgba(0,0,0,0.12); }
        .card-img-top { height:200px; object-fit:cover; background:#f8f9fa; }
        .status-badge { position:absolute; top: 15px; right: 15px; z-index:2; font-size:.85rem; padding:5px 12px; }
        .badge-lost { background-color:#e63946; }
        .badge-found { background-color:#2a9d8f; }
        .badge-pending { background-color:#f4a261; }
        .category-badge { background-color:#6c757d; color:white; padding:4px 8px; border-radius:4px; font-size:.8rem; display:inline-block; margin-bottom:8px; }
        .claim-meta { font-size:.9rem; color:#6c757d; }
    </style>
    </head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="menu.php">
                <i class="fas fa-search-location me-2"></i>
                <span>Ping2Retrieve</span>
            </a>
            <div class="d-flex align-items-center">
                <a href="menu.php" class="btn btn-outline-light me-2"><i class="fas fa-arrow-left me-1"></i> Back</a>
                <a href="../authentication/signout.php" class="btn btn-outline-light">
                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <h2 class="section-title">My Claims</h2>
        <?php if (empty($claims)): ?>
            <div class="no-items text-center bg-white p-4 rounded shadow-sm">
                <i class="fas fa-inbox fa-3x text-muted mb-2"></i>
                <h3 class="h5">No claims submitted</h3>
                <p class="text-muted">Submit a claim from an item’s details.</p>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($claims as $c): ?>
                <?php
                    $rawPath = isset($c['image_path']) ? trim($c['image_path']) : '';
                    $imgPath = '';
                    if ($rawPath !== '') {
                        if (preg_match('~^https?://~i', $rawPath)) {
                            $imgPath = $rawPath;
                        } else {
                            $clean = ltrim($rawPath, '/');
                            if (stripos($clean, 'public/assets/uploads/') === 0) {
                                $imgPath = '../' . $clean;
                            } elseif (stripos($clean, 'assets/uploads/') === 0) {
                                $imgPath = '../public/' . $clean;
                            } elseif (strpos($clean, '/') === false) {
                                $imgPath = '../public/assets/uploads/' . $clean;
                            } else {
                                $imgPath = '../public/' . $clean;
                            }
                        }
                    }
                ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100">
                        <div class="position-relative">
                            <?php if (!empty($imgPath)): ?>
                                <img src="<?= htmlspecialchars($imgPath) ?>" class="card-img-top" alt="<?= htmlspecialchars($c['item_name']) ?>" onerror="this.onerror=null;this.src='../assets/no-image.png';">
                            <?php else: ?>
                                <img src="../assets/no-image.png" class="card-img-top" alt="No Image">
                            <?php endif; ?>
                            <span class="badge rounded-pill status-badge <?= $c['item_status']==='lost'?'badge-lost':'badge-found' ?>"><?= ucfirst($c['item_status']) ?></span>
                            <?php if ($c['claim_status'] === 'pending'): ?>
                                <span class="badge rounded-pill status-badge badge-pending" style="top: 50px; right: 15px;">Pending</span>
                            <?php elseif ($c['claim_status'] === 'approved'): ?>
                                <span class="badge rounded-pill bg-success status-badge" style="top: 50px; right: 15px;">Approved</span>
                            <?php else: ?>
                                <span class="badge rounded-pill bg-danger status-badge" style="top: 50px; right: 15px;">Rejected</span>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title mb-1"><?= htmlspecialchars($c['item_name']) ?></h5>
                            <span class="category-badge mb-2"><?= htmlspecialchars($c['item_category']) ?></span>
                            <p class="claim-meta mb-1"><i class="fas fa-calendar me-1"></i> <?= htmlspecialchars($c['item_date']) ?></p>
                            <p class="text-truncate" title="<?= htmlspecialchars($c['reason']) ?>">Reason: <?= htmlspecialchars($c['reason']) ?></p>
                            <p class="text-muted mb-0">Location: <?= htmlspecialchars($c['location']) ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


