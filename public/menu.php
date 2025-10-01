<?php
// public/menu.php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
    header("Location: ../authentication/signin.php");
    exit();
}

// Include MySQLi database connection
require_once __DIR__ . '/../authentication/db_con.php';

$current_user_id = $_SESSION['user_id'];

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search_query = isset($_GET['search']) ? $_GET['search'] : '';
$category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';
$location_filter = isset($_GET['location']) ? trim($_GET['location']) : '';
$date_from = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';

// Load categories for dropdown
$categories = [];
$catRes = $conn->query("SELECT DISTINCT item_category FROM items WHERE item_category IS NOT NULL AND item_category <> '' ORDER BY item_category");
if ($catRes) {
    while ($row = $catRes->fetch_assoc()) { $categories[] = $row['item_category']; }
}

// Build the SQL query with JOIN (original)
$sql = "SELECT items.id, items.item_name, items.item_category, items.description, 
        items.image_path, items.status, items.location, items.lost_date, 
        DATE_FORMAT(items.lost_date, '%M %e, %Y') AS formatted_date,
        users.full_name AS reporter_name,
        users.email AS contact_info
        FROM items
        INNER JOIN users ON items.reporter_id = users.id";

$where = [];
$params = [];
$types = '';

// Hide items marked pending or approved; show only NULL or other statuses (e.g., rejected)
$where[] = "(items.approval_status IS NULL OR items.approval_status NOT IN ('pending','approved'))";

// Apply status filter
if ($status_filter !== 'all') {
    $where[] = "items.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

// Apply search filter
if (!empty($search_query)) {
    $where[] = "(items.item_name LIKE ? OR items.description LIKE ? OR items.item_category LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
    $types .= 'sss';
}

// Apply category filter
if ($category_filter !== '') {
    $where[] = "items.item_category = ?";
    $params[] = $category_filter;
    $types .= 's';
}

// Apply location filter
if ($location_filter !== '') {
    $where[] = "items.location LIKE ?";
    $params[] = "%$location_filter%";
    $types .= 's';
}

// Date range filter on lost_date
if ($date_from !== '' && $date_to !== '') {
    $where[] = "DATE(items.lost_date) BETWEEN ? AND ?";
    $params[] = $date_from;
    $params[] = $date_to;
    $types .= 'ss';
} elseif ($date_from !== '') {
    $where[] = "DATE(items.lost_date) >= ?";
    $params[] = $date_from;
    $types .= 's';
} elseif ($date_to !== '') {
    $where[] = "DATE(items.lost_date) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

// Add WHERE clause if needed
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

// Order by most recent
$sql .= " ORDER BY items.lost_date DESC";

// Prepare and execute the query
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die('Error preparing query: ' . $conn->error);
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$items = $result->fetch_all(MYSQLI_ASSOC);

// Fetch current user details (name, email)
$current_user_name = isset($_SESSION['username']) ? $_SESSION['username'] : '';
$current_user_email = '';
$usr = $conn->prepare("SELECT full_name, email FROM users WHERE id = ? LIMIT 1");
if ($usr) {
    $usr->bind_param('i', $current_user_id);
    $usr->execute();
    $uRes = $usr->get_result();
    if ($u = $uRes->fetch_assoc()) {
        if (!empty($u['full_name'])) { $current_user_name = $u['full_name']; }
        if (!empty($u['email'])) { $current_user_email = $u['email']; }
    }
    $usr->close();
}

// Fetch current user's claims
$user_claims = [];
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
$cs = $conn->prepare($claims_sql);
if ($cs) {
    $cs->bind_param('i', $current_user_id);
    $cs->execute();
    $cr = $cs->get_result();
    $user_claims = $cr->fetch_all(MYSQLI_ASSOC);
    $cs->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Ping2Retrieve</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --light: #f8f9fa;
            --dark: #212529;
            --accent: #f72585;
            --success: #2a9d8f;
            --danger: #e63946;
        }
        
        body {
            background-color: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 15px 0;
        }
        
        .card {
            border: none;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.12);
            cursor: pointer;
        }
        
        .card-img-top {
            height: 200px;
            object-fit: cover;
            background-color: #f8f9fa;
        }
        
        .badge-lost {
            background-color: var(--danger);
        }
        
        .badge-found {
            background-color: var(--success);
        }
        
        .item-container {
            margin-bottom: 25px;
        }
        
        .modal-content {
            border-radius: 12px;
            border: none;
        }
        
        .section-title {
            position: relative;
            padding-bottom: 15px;
            margin-bottom: 30px;
            font-size: 1.8rem;
            color: var(--primary);
        }
        
        .section-title:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--accent);
            border-radius: 2px;
        }
        
        .search-bar {
            max-width: 600px;
            margin: 0 auto 20px;
        }
        
        .filter-buttons .btn {
            border-radius: 30px;
            margin: 0 5px 15px;
            min-width: 150px;
        }
        
        .status-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            z-index: 2;
            font-size: 0.9rem;
            padding: 5px 12px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #4cc9f0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
        
        .report-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.4);
            z-index: 100;
        }
        
        .welcome-banner {
            background: linear-gradient(120deg, #4361ee, #3a0ca3);
            color: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
        }
        
        .no-items {
            text-align: center;
            padding: 40px 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        
        .no-items i {
            font-size: 5rem;
            color: #dee2e6;
            margin-bottom: 20px;
        }
        
        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }
        
        .action-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            height: 100%;
            text-align: center;
            padding: 25px 15px;
            background: white;
        }
        
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.12);
        }
        
        .action-card i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: var(--primary);
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .item-details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .detail-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }
        
        .detail-card h6 {
            color: var(--primary);
            margin-bottom: 15px;
        }
        
        .contact-form {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }
        
        .contact-form textarea {
            min-height: 100px;
        }
        
        .back-btn {
            margin-bottom: 20px;
        }
        
        .claim-section {
            margin-top: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .placeholder-image {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 200px;
            background-color: #f0f0f0;
            color: #888;
            border-radius: 8px;
        }
        
        .category-badge {
            background-color: #6c757d;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            margin-bottom: 8px;
            display: inline-block;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="menu.php">
                <i class="fas fa-search-location me-2"></i>
                <span>Ping2Retrieve</span>
            </a>
            
            <div class="d-flex align-items-center">
                <div class="user-info me-3">
                    <div class="user-avatar me-2">
                        <?= isset($_SESSION['username']) ? strtoupper(substr(htmlspecialchars($_SESSION['username']), 0, 1)) : 'U' ?>
                    </div>
                    <span class="text-white"><?= isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'User' ?></span>
                </div>
                <a href="../authentication/signout.php" class="btn btn-outline-light">
                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2>Welcome, <?= isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'User' ?>!</h2>
                    <p class="mb-0">Find your lost belongings or help others find theirs</p>
                </div>
                <div class="col-md-4 text-center">
                    <i class="fas fa-search fa-3x"></i>
                </div>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="search-bar">
            <form method="GET" class="input-group shadow">
                <input type="text" class="form-control form-control-lg" 
                       name="search" placeholder="Search for items..."
                       value="<?= htmlspecialchars($search_query) ?>">
                <input type="hidden" name="status" value="<?= $status_filter ?>">
                <button class="btn btn-primary btn-lg" type="submit">
                    <i class="fas fa-search"></i>
                </button>
            </form>
        </div>

        <!-- Filter Toggle Button -->
        <div class="text-center mb-3">
            <button class="btn btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#filterSection" aria-expanded="false" aria-controls="filterSection">
                <i class="fas fa-filter me-1"></i> Show Filters
            </button>
        </div>

        <!-- Filter Options -->
        <div class="collapse mb-4" id="filterSection">
            <div class="card card-body">
                <form method="GET" class="row g-3">
                    <input type="hidden" name="search" value="<?= htmlspecialchars($search_query) ?>">
                    <input type="hidden" name="status" value="<?= $status_filter ?>">
                    
                    <div class="col-md-3">
                        <select class="form-select" name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>" <?= $category_filter===$cat?'selected':'' ?>><?= htmlspecialchars($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <input type="text" class="form-control" name="location" placeholder="Filter by location" value="<?= htmlspecialchars($location_filter) ?>">
                    </div>
                    
                    <div class="col-md-2">
                        <input type="date" class="form-control" name="date_from" placeholder="From" value="<?= htmlspecialchars($date_from) ?>">
                    </div>
                    
                    <div class="col-md-2">
                        <input type="date" class="form-control" name="date_to" placeholder="To" value="<?= htmlspecialchars($date_to) ?>">
                    </div>
                    
                    <div class="col-md-2">
                        <div class="d-flex gap-2">
                            <button class="btn btn-outline-primary" type="submit">
                                <i class="fas fa-filter me-1"></i> Apply
                            </button>
                            <a class="btn btn-outline-secondary" href="menu.php">
                                <i class="fas fa-rotate me-1"></i> Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- User Actions -->
        <div class="row mb-4">
            <!-- <div class="col-md-4 mb-3">
                <div class="action-card">
                    <i class="fas fa-search"></i>
                    <h4>Browse Items</h4>
                    <p>View all lost and found items</p>
                </div>
            </div> -->
            <div class="col-md-4 mb-3">
                <div class="action-card" data-bs-toggle="modal" data-bs-target="#reportModal">
                    <i class="fas fa-plus-circle"></i>
                    <h4>Report Item</h4>
                    <p>Report a lost or found item</p>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <a class="action-card text-decoration-none d-block" href="my_claims.php">
                    <i class="fas fa-clipboard-check"></i>
                    <h4>My Claims</h4>
                    <p>View your claim requests</p>
                </a>
            </div>
        </div>

        <!-- Filter Buttons -->
        <div class="d-flex flex-wrap justify-content-center mb-4 filter-buttons">
            <a href="?status=all&search=<?= urlencode($search_query) ?>" 
               class="btn <?= $status_filter === 'all' ? 'btn-primary' : 'btn-outline-primary' ?>">
                <i class="fas fa-list me-1"></i> All Items
            </a>
            <a href="?status=lost&search=<?= urlencode($search_query) ?>" 
               class="btn <?= $status_filter === 'lost' ? 'btn-danger' : 'btn-outline-danger' ?>">
                <i class="fas fa-question-circle me-1"></i> Lost Items
            </a>
            <a href="?status=found&search=<?= urlencode($search_query) ?>" 
               class="btn <?= $status_filter === 'found' ? 'btn-success' : 'btn-outline-success' ?>">
                <i class="fas fa-check-circle me-1"></i> Found Items
            </a>
        </div>

        <!-- Items Grid -->
        <h2 class="section-title">Recently Reported Items</h2>
        
        <div class="row">
            <?php if (empty($items)): ?>
                <div class="col-12">
                    <div class="no-items">
                        <i class="fas fa-inbox"></i>
                        <h3>No items found</h3>
                        <p class="text-muted">Try changing your search or filter criteria</p>
                        <a href="menu.php" class="btn btn-primary mt-2">
                            <i class="fas fa-sync me-1"></i> Reset Filters
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <div class="col-md-6 col-lg-4 item-container">
                        <div class="card h-100" onclick="showItemDetails(<?= $item['id'] ?>)">
                            <div class="position-relative">
                                <?php if (!empty($item['image_path'])): ?>
                                    <img src="<?= htmlspecialchars($item['image_path']) ?>" 
                                         class="card-img-top" 
                                         alt="<?= htmlspecialchars($item['item_name']) ?>">
                                <?php else: ?>
                                    <div class="placeholder-image">
                                        <div class="text-center">
                                            <i class="fas fa-image fa-3x text-muted mb-2"></i>
                                            <p>No Image Available</p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <span class="badge rounded-pill status-badge <?= $item['status'] === 'lost' ? 'badge-lost' : 'badge-found' ?>">
                                    <?= ucfirst($item['status']) ?>
                                </span>
                            </div>
                            <div class="card-body">
                                <h5 class="card-title"><?= htmlspecialchars($item['item_name']) ?></h5>
                                <span class="category-badge"><?= htmlspecialchars($item['item_category']) ?></span>
                                <p class="card-text">
                                    <small class="text-muted">
                                        Reported by: <?= htmlspecialchars($item['reporter_name']) ?>
                                    </small>
                                </p>
                                <p class="card-text text-muted">
                                    <small>Reported on: <?= htmlspecialchars($item['formatted_date']) ?></small>
                                </p>
                                <p class="card-text text-truncate">
                                    <?= htmlspecialchars($item['description']) ?>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    

    <!-- Report Item Button -->
    <button class="btn btn-primary report-btn" data-bs-toggle="modal" data-bs-target="#reportModal">
        <i class="fas fa-plus"></i>
    </button>

    <!-- Modals -->
    <!-- Item Details Modal -->
    <div class="modal fade" id="itemModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="itemName"></h5>
                    <span class="badge rounded-pill ms-2" id="itemStatusBadge"></span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <button class="btn btn-outline-secondary back-btn" onclick="$('#itemModal').modal('hide')">
                        <i class="fas fa-arrow-left me-1"></i> Back to Items
                    </button>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div id="itemImageContainer">
                                <!-- Image will be placed here by JavaScript -->
                            </div>
                            <div class="mb-3">
                                <h6>Description</h6>
                                <p id="itemDescription"></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="item-details-grid">
                                <div class="detail-card">
                                    <h6><i class="fas fa-tag me-2 text-primary"></i> Category</h6>
                                    <p id="itemCategory"></p>
                                </div>
                                
                                <div class="detail-card">
                                    <h6><i class="fas fa-map-marker-alt me-2 text-primary"></i> Location</h6>
                                    <p id="itemLocation"></p>
                                </div>
                                
                                <div class="detail-card">
                                    <h6><i class="fas fa-calendar me-2 text-primary"></i> Date</h6>
                                    <p id="itemDate"></p>
                                </div>
                                
                                <div class="detail-card">
                                    <h6><i class="fas fa-user me-2 text-primary"></i> Reported By</h6>
                                    <p id="reporterName"></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="claimSection" class="claim-section" style="display:none;">
                        <h5 class="mb-3"><i class="fas fa-clipboard-check me-2 text-primary"></i> Submit Claim Request/Found Item</h5>
                        <form id="claimForm">
                            <input type="hidden" name="item_id" id="claimItemId">
                            <input type="hidden" name="item_status" id="itemStatus">
                            <div class="mb-3">
                                <label class="form-label">Claimant Name</label>
                                <input type="text" name="claimant_name" class="form-control" required readonly aria-readonly="true">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Contact Information</label>
                                <input type="text" name="contact_info" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" id="claimReasonLabel">Reason for Claim</label>
                                <textarea name="reason" class="form-control" 
                                          placeholder="Explain why you're claiming this item..." required></textarea>
                            </div>
                            <div class="mb-3" id="claimTypeSection">
                                <label class="form-label">Claim Type</label>
                                <div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="claim_type" id="claimOwner" value="owner" checked>
                                        <label class="form-check-label" for="claimOwner">I'm the owner</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="claim_type" id="claimFound" value="found">
                                        <label class="form-check-label" for="claimFound">I found the owner</label>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100" id="claimSubmitBtn">
                                <i class="fas fa-paper-plane me-1"></i> Submit Claim Request
                            </button>
                        </form>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Item Modal -->
    <div class="modal fade" id="reportModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Report Lost/Found Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="reportForm" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Item Name</label>
                            <input type="text" name="item_name" class="form-control" placeholder="e.g., Wallet, Laptop, Keys" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Item Category</label>
                            <select name="item_category" class="form-select" required>
                                <option value="">Select Category</option>
                                <option value="Electronics">Electronics</option>
                                <option value="Clothing">Clothing</option>
                                <option value="Accessories">Accessories</option>
                                <option value="Documents">Documents</option>
                                <option value="Jewelry">Jewelry</option>
                                <option value="Books">Books</option>
                                <option value="Bags">Bags</option>
                                <option value="Keys">Keys</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Provide detailed description of the item" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="status" id="statusLost" value="lost" checked>
                                    <label class="form-check-label" for="statusLost">Lost</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="status" id="statusFound" value="found">
                                    <label class="form-check-label" for="statusFound">Found</label>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <input type="text" name="location" class="form-control" placeholder="Where was it lost/found?" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Date</label>
                            <input type="date" name="lost_date" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Item Image</label>
                            <input type="file" name="item_image" class="form-control" accept="image/*">
                            <small class="text-muted">Max size 2MB (JPG, PNG)</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Report Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Toast for success messages -->
    <div class="toast align-items-center text-white bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body" id="toastMessage"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Current user ID
        const currentUserId = <?= $current_user_id ?>;
        const currentUserName = <?= json_encode($current_user_name) ?>;
        const currentUserEmail = <?= json_encode($current_user_email) ?>;
        
        // Toast initialization
        const toastEl = document.querySelector('.toast');
        const toast = new bootstrap.Toast(toastEl, { delay: 3000 });
        
        // Function to show item details
        function showItemDetails(itemId) {
            fetch('action/get_item_details.php?id=' + itemId)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    document.getElementById('itemName').textContent = data.item_name;
                    document.getElementById('itemDescription').textContent = data.description;
                    
                    // Set status badge
                    const badge = document.getElementById('itemStatusBadge');
                    badge.textContent = data.status.charAt(0).toUpperCase() + data.status.slice(1);
                    badge.className = 'badge rounded-pill ms-2 ' + 
                        (data.status === 'lost' ? 'badge-lost' : 'badge-found');
                    
                    // Set image
                    const imgContainer = document.getElementById('itemImageContainer');
                    if (data.image_path) {
                        imgContainer.innerHTML = `<img src="${data.image_path}" class="img-fluid rounded mb-3" alt="Item Image">`;
                    } else {
                        imgContainer.innerHTML = `
                            <div class="placeholder-image mb-3">
                                <div class="text-center">
                                    <i class="fas fa-image fa-3x text-muted mb-2"></i>
                                    <p>No Image Available</p>
                                </div>
                            </div>`;
                    }
                    
                    // Set other details
                    document.getElementById('itemCategory').textContent = data.item_category;
                    document.getElementById('itemLocation').textContent = data.location;
                    document.getElementById('itemDate').textContent = data.formatted_date;
                    document.getElementById('reporterName').textContent = data.reporter_name;
                    const contactInfoEl = document.getElementById('contactInfo');
                    if (contactInfoEl) {
                        contactInfoEl.textContent = data.contact_info || '';
                    }
                    
                    // Set claim form data if present
                    const claimItemIdEl = document.getElementById('claimItemId');
                    if (claimItemIdEl) {
                        claimItemIdEl.value = itemId;
                    }
                    const itemStatusEl = document.getElementById('itemStatus');
                    if (itemStatusEl) {
                        itemStatusEl.value = data.status;
                    }

                    // Adjust claim UI based on item status
                    const reasonLabel = document.getElementById('claimReasonLabel');
                    const submitBtn = document.getElementById('claimSubmitBtn');
                    if (reasonLabel && submitBtn) {
                        const claimTypeSection = document.getElementById('claimTypeSection');
                        const claimantLabel = document.querySelector('#claimSection label[for="claimant_name"]') || document.querySelector('#claimSection .form-label');
                        if (data.status === 'lost') {
                            reasonLabel.textContent = 'Found details';
                            submitBtn.innerHTML = '<i class="fas fa-paper-plane me-1"></i> Submit Found Item';
                            if (claimTypeSection) claimTypeSection.style.display = 'none';
                            if (claimantLabel) claimantLabel.textContent = 'Reporter Name';
                        } else if (data.status === 'found') {
                            reasonLabel.textContent = 'Reason for Claim';
                            submitBtn.innerHTML = '<i class="fas fa-paper-plane me-1"></i> Submit Claim Request';
                            if (claimTypeSection) claimTypeSection.style.display = 'block';
                            if (claimantLabel) claimantLabel.textContent = 'Claimant Name';
                        } else {
                            reasonLabel.textContent = 'Reason for Claim';
                            submitBtn.innerHTML = '<i class="fas fa-paper-plane me-1"></i> Submit Claim Request';
                            if (claimTypeSection) claimTypeSection.style.display = 'block';
                            if (claimantLabel) claimantLabel.textContent = 'Claimant Name';
                        }
                    }
                    
                    // Show claim section only if not the reporter
                    const claimSection = document.getElementById('claimSection');
                    if (claimSection) {
                        if (data.reporter_id == currentUserId) {
                            claimSection.style.display = 'none';
                        } else {
                            claimSection.style.display = 'block';
                        }
                    }
                    
                    // Show the modal
                    const modal = new bootstrap.Modal(document.getElementById('itemModal'));
                    
                    // Auto-fill claimant fields with current user
                    const nameInput = document.querySelector('#claimForm input[name="claimant_name"]');
                    if (nameInput && currentUserName) nameInput.value = currentUserName;
                    const contactInput = document.querySelector('#claimForm input[name="contact_info"]');
                    if (contactInput && currentUserEmail) contactInput.value = currentUserEmail;
                    
                    modal.show();
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('Error loading item details', 'danger');
                });
        }
        
        // Set today's date as default for report form
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            document.querySelector('input[name="lost_date"]').value = today;
        });
        
        // Form submission handling for report
        document.getElementById('reportForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            // Add reporter information
            formData.append('reporter_id', currentUserId);
            
            // Close the modal immediately
            const reportModal = bootstrap.Modal.getInstance(document.getElementById('reportModal'));
            reportModal.hide();
            
            fetch('action/report_item.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Show success message
                    showToast('Item reported successfully!', 'success');
                    
                    // Reset form
                    document.getElementById('reportForm').reset();
                    
                    // Refresh page after delay to show new item
                    setTimeout(() => location.reload(), 2000);
                } else {
                    showToast('Error: ' + (data.message || 'Report failed'), 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred. Please try again.', 'danger');
            });
        });
        
        // Form submission handling for claim
        const claimForm = document.getElementById('claimForm');
        if (claimForm) {
            claimForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(claimForm);
                fetch('action/submit_claim.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not ok');
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        showToast('Claim submitted successfully!', 'success');
                        // Hide claim section after submit
                        const claimSection = document.getElementById('claimSection');
                        if (claimSection) claimSection.style.display = 'none';
                        // Optionally refresh to reflect status change
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showToast('Error: ' + (data.message || 'Claim failed'), 'danger');
                    }
                })
                .catch(err => {
                    console.error(err);
                    showToast('An error occurred while submitting claim.', 'danger');
                });
            });
        }
        
        // Function to show toast messages
        function showToast(message, type = 'success') {
            const toast = bootstrap.Toast.getOrCreateInstance(toastEl);
            const toastBody = document.getElementById('toastMessage');
            
            // Set message and styling
            toastBody.textContent = message;
            toastEl.className = `toast align-items-center text-white bg-${type} border-0`;
            
            // Show the toast
            toast.show(); 
        }
    </script>
</body>
</html>