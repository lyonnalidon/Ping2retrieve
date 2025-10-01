<?php
// admin/items.php
session_start();
require_once '../authentication/db_con.php';

// Redirect if not logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$admin_id = $_SESSION['admin_id'];
$admin_name = $_SESSION['admin_name'];

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search_query = isset($_GET['search']) ? $_GET['search'] : '';

// Build SQL query with users join (original)
$sql = "SELECT items.id, items.item_name, items.item_category, items.description, 
        items.image_path, items.status, items.location, items.lost_date, 
        DATE_FORMAT(items.lost_date, '%M %e, %Y') AS formatted_date,
        users.full_name AS reporter_name,
        users.email AS contact_info,
        items.approval_status
        FROM items
        INNER JOIN users ON items.reporter_id = users.id";

$where = [];
$params = [];
$types = '';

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Ping2Retrieve</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Modern Professional Dashboard Styles */
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        
        :root {
            --primary-color: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary-color: #64748b;
            --success-color: #059669;
            --danger-color: #dc2626;
            --warning-color: #d97706;
            --background: #f8fafc;
            --surface: #ffffff;
            --border: #e2e8f0;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--background);
            color: var(--text-primary);
            line-height: 1.6;
            font-weight: 400;
        }

        /* Header Styles */
        .admin-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-lg);
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(10px);
        }

        .logo h1 {
            font-size: 1.5rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .logo i {
            font-size: 1.75rem;
            color: #fbbf24;
        }

        .admin-nav ul {
            display: flex;
            list-style: none;
            gap: 2rem;
            align-items: center;
        }

        .admin-nav a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            transition: all 0.2s ease;
        }

        .admin-nav a:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-1px);
        }

        /* Main Layout */
        .admin-main {
            display: flex;
            min-height: calc(100vh - 80px);
        }

        /* Sidebar Styles */
        .sidebar {
            width: 280px;
            background: var(--surface);
            box-shadow: var(--shadow-md);
            border-right: 1px solid var(--border);
            position: relative;
            z-index: 100;
        }

        .sidebar::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--success-color));
        }

        .sidebar-menu {
            list-style: none;
            padding: 1.5rem 0;
        }

        .sidebar-menu li {
            margin: 0.25rem 1rem;
        }

        .sidebar-menu a {
            color: var(--text-secondary);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.875rem 1.25rem;
            border-radius: 0.75rem;
            font-weight: 500;
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
        }

        .sidebar-menu a::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 0;
            background: var(--primary-color);
            transition: width 0.2s ease;
        }

        .sidebar-menu li.active a,
        .sidebar-menu a:hover {
            color: var(--primary-color);
            background: rgba(37, 99, 235, 0.08);
            transform: translateX(4px);
        }

        .sidebar-menu li.active a::before,
        .sidebar-menu a:hover::before {
            width: 4px;
        }

        .sidebar-menu i {
            font-size: 1.125rem;
            width: 1.25rem;
            text-align: center;
        }

        /* Content Area */
        .content {
            flex: 1;
            padding: 2rem;
            overflow-y: auto;
        }

        /* Welcome Section */
        .welcome-box {
            background: var(--surface);
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border);
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .welcome-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--success-color));
        }

        .welcome-box h2 {
            font-size: 1.75rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .welcome-box p {
            color: var(--text-secondary);
            font-size: 1rem;
        }

        /* Search Bar */
        .search-bar {
            max-width: 600px;
            margin: 0 auto 2rem;
        }

        .search-bar .input-group {
            box-shadow: var(--shadow-md);
            border-radius: 1rem;
            overflow: hidden;
        }

        .search-bar .form-control {
            border: none;
            padding: 1rem 1.5rem;
            font-size: 1rem;
            background: var(--surface);
        }

        .search-bar .form-control:focus {
            box-shadow: none;
            background: var(--surface);
        }

        .search-bar .btn {
            padding: 1rem 1.5rem;
            background: var(--primary-color);
            border: none;
            font-weight: 500;
        }

        .search-bar .btn:hover {
            background: var(--primary-dark);
        }

        /* Filter Buttons */
        .filter-buttons {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .filter-buttons .btn {
            border-radius: 2rem;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            border: 2px solid transparent;
            transition: all 0.2s ease;
            min-width: 140px;
        }

        .filter-buttons .btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        /* Section Title */
        .section-title {
            font-size: 1.75rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 2rem;
            position: relative;
            padding-bottom: 1rem;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--success-color));
            border-radius: 2px;
        }

        /* Cards Grid */
        .card {
            border: none;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
            height: 100%;
            background: var(--surface);
            border: 1px solid var(--border);
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
            border-color: var(--primary-color);
        }

        .card-img-top {
            height: 200px;
            object-fit: cover;
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
        }

        .card-body {
            padding: 1.5rem;
        }

        .card-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.75rem;
        }

        .card-text {
            color: var(--text-secondary);
            font-size: 0.875rem;
            line-height: 1.5;
        }

        /* Status Badges */
        .status-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            z-index: 2;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.375rem 0.75rem;
            border-radius: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .badge-lost {
            background: linear-gradient(135deg, var(--danger-color), #ef4444);
            color: white;
        }

        .badge-found {
            background: linear-gradient(135deg, var(--success-color), #10b981);
            color: white;
        }

        .badge-pending {
            background: linear-gradient(135deg, var(--warning-color), #f59e0b);
            color: white;
        }

        .category-badge {
            background: var(--secondary-color);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 0.5rem;
            font-size: 0.75rem;
            font-weight: 500;
            margin-bottom: 0.75rem;
            display: inline-block;
        }

        /* No Items State */
        .no-items {
            text-align: center;
            padding: 3rem 2rem;
            background: var(--surface);
            border-radius: 1rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border);
        }

        .no-items i {
            font-size: 3rem;
            color: var(--text-secondary);
            margin-bottom: 1rem;
        }

        .no-items h3 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .no-items p {
            color: var(--text-secondary);
            margin-bottom: 1.5rem;
        }

        /* Floating Action Button */
        .report-btn {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            width: 64px;
            height: 64px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border: none;
            color: white;
            box-shadow: var(--shadow-xl);
            z-index: 1000;
            transition: all 0.3s ease;
        }

        .report-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 25px 50px -12px rgba(37, 99, 235, 0.4);
        }

        /* Modal Enhancements */
        .modal-content {
            border: none;
            border-radius: 1rem;
            box-shadow: var(--shadow-xl);
        }

        .modal-header {
            border-bottom: 1px solid var(--border);
            padding: 1.5rem 2rem;
        }

        .modal-body {
            padding: 2rem;
        }

        .modal-footer {
            border-top: 1px solid var(--border);
            padding: 1.5rem 2rem;
        }

        /* Form Controls */
        .form-control, .form-select {
            border: 1px solid var(--border);
            border-radius: 0.5rem;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            transition: all 0.2s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        /* Buttons */
        .btn {
            border-radius: 0.5rem;
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            transition: all 0.2s ease;
        }

        .btn-primary {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
            transform: translateY(-1px);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .admin-header {
                padding: 1rem;
            }
            
            .sidebar {
                width: 100%;
                position: fixed;
                left: -100%;
                transition: left 0.3s ease;
            }
            
            .sidebar.active {
                left: 0;
            }
            
            .content {
                padding: 1rem;
            }
            
            .filter-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .filter-buttons .btn {
                width: 100%;
                max-width: 300px;
            }
        }

        /* Loading States */
        .loading {
            opacity: 0.6;
            pointer-events: none;
        }

        /* Toast Notifications */
        .toast {
            border-radius: 0.75rem;
            border: none;
            box-shadow: var(--shadow-lg);
        }

        /* Item Details Grid */
        .item-details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .detail-card {
            background: var(--surface);
            border-radius: 0.75rem;
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border);
        }

        .detail-card h6 {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .claim-section {
            margin-top: 2rem;
            padding: 1.5rem;
            background: var(--background);
            border-radius: 0.75rem;
            border: 1px solid var(--border);
        }
    </style>
</head>
<body>
    <header class="admin-header">
        <div class="logo"><h1><i class="fas fa-search-location me-2"></i>Ping2Retrieve Admin</h1></div>
        <nav class="admin-nav">
            <ul>
                <li><a href="#"><i class="fas fa-user"></i> <?= htmlspecialchars($admin_name) ?></a></li>
                <li><a href="authentication/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </header>
    
    <main class="admin-main">
        <aside class="sidebar">
            <ul class="sidebar-menu">
                <li class="active"><a href="items.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="claims.php"><i class="fas fa-clipboard-check"></i> Claims</a></li>
                <li><a href="manage_users.php"><i class="fas fa-users"></i> Users</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="activity_logs.php"><i class="fas fa-folder-open"></i> Activity Logs</a></li>

                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            </ul>
        </aside>
        
        <div class="content">
            <div class="welcome-box">
                <h2>Welcome, <?= htmlspecialchars($admin_name) ?>!</h2>
                <p>Manage lost and found items, user claims, and system settings</p>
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
            <h2 class="section-title">Reported Items</h2>
            
            <div class="row">
                <?php if (empty($items)): ?>
                    <div class="col-12">
                        <div class="no-items">
                            <i class="fas fa-inbox"></i>
                            <h3>No items found</h3>
                            <p class="text-muted">Try changing your search or filter criteria</p>
                            <a href="items.php" class="btn btn-primary mt-2">
                                <i class="fas fa-sync me-1"></i> Reset Filters
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100" onclick="showItemDetails(<?= $item['id'] ?>)">
                                <div class="position-relative">
                                    <?php
                                        $rawPath = isset($item['image_path']) ? trim($item['image_path']) : '';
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
                                    <?php if (!empty($imgPath)): ?>
                                        <img src="<?= htmlspecialchars($imgPath) ?>"
                                             class="card-img-top"
                                             alt="<?= htmlspecialchars($item['item_name']) ?>"
                                             onerror="this.onerror=null;this.src='../assets/no-image.png';">
                                    <?php else: ?>
                                        <img src="../assets/no-image.png" class="card-img-top" alt="No Image">
                                    <?php endif; ?>
                                    
                                    <!-- Status Badge -->
                                    <span class="badge rounded-pill status-badge 
                                        <?= $item['status'] === 'lost' ? 'badge-lost' : 'badge-found' ?>"> 
                                        <?= ucfirst($item['status']) ?>
                                    </span>
                                    
                                    <!-- Approval Status Badge -->
                                    <?php if ($item['approval_status'] === 'pending'): ?>
                                        <span class="badge rounded-pill status-badge badge-pending" 
                                              style="top: 50px; right: 15px;"> 
                                            Pending Approval
                                        </span>
                                    <?php endif; ?>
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
    </main>
    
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
                                
                                <div class="detail-card">
                                    <h6><i class="fas fa-envelope me-2 text-primary"></i> Contact</h6>
                                    <p id="contactInfo"></p>
                                </div>
                                
                                <div class="detail-card">
                                    <h6><i class="fas fa-clipboard-check me-2 text-primary"></i> Approval Status</h6>
                                    <p id="approvalStatus"></p>
                                </div>
                            </div>
                            
                            <!-- Claim Request Section -->
                            <div class="claim-section" id="claimSection">
                                <h6>Submit Claim Request</h6>
                                <form id="claimForm">
                                    <input type="hidden" name="item_id" id="claimItemId">
                                    <input type="hidden" name="item_status" id="itemStatus">
                                    <div class="mb-3">
                                        <label class="form-label">Claimant Name</label>
                                        <input type="text" name="claimant_name" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Contact Information</label>
                                        <input type="text" name="contact_info" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Reason for Claim</label>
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
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-paper-plane me-1"></i> Submit Claim Request
                                    </button>
                                </form>
                                
                                <!-- Admin Approval Actions removed; manage in claims page -->
                            </div>
                        </div>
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
        // Toast initialization
        const toastEl = document.querySelector('.toast');
        const toast = new bootstrap.Toast(toastEl, { delay: 3000 });
        
        // Function to show item details (original image logic)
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
                    
                    // Set image (no normalization, use placeholder when missing)
                    const imgContainer = document.getElementById('itemImageContainer');
                    let src = data.image_path || '';
                    if (src && !/^https?:/i.test(src)) {
                        src = src.replace(/^\//, '');
                        if (src.startsWith('public/assets/uploads/')) {
                            src = '../' + src;
                        } else if (src.startsWith('assets/uploads/')) {
                            src = '../public/' + src;
                        } else if (src.indexOf('/') === -1) {
                            src = '../public/assets/uploads/' + src;
                        } else {
                            src = '../public/' + src;
                        }
                    }
                    if (src) {
                        imgContainer.innerHTML = `<img src="${src}" class="img-fluid rounded mb-3" alt="Item Image" onerror="this.onerror=null;this.src='../assets/no-image.png';">`;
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
                    document.getElementById('contactInfo').textContent = data.contact_info;
                    document.getElementById('approvalStatus').textContent = data.approval_status.charAt(0).toUpperCase() + data.approval_status.slice(1);
                    
                    // Set claim form data
                    document.getElementById('claimItemId').value = itemId;
                    document.getElementById('itemStatus').value = data.status;
                    
                    // Show admin actions only for pending items
                    const adminActions = document.getElementById('adminActions');
                    if (data.approval_status === 'pending') {
                        adminActions.style.display = 'flex';
                    } else {
                        adminActions.style.display = 'none';
                    }
                    
                    // Show the modal
                    const modal = new bootstrap.Modal(document.getElementById('itemModal'));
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
        
        // Form submission handling for report (original)
        document.getElementById('reportForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            // Add reporter information (admin)
            formData.append('reporter_id', <?= $admin_id ?>);
            // Close the modal immediately
            const reportModal = bootstrap.Modal.getInstance(document.getElementById('reportModal')) || bootstrap.Modal.getOrCreateInstance(document.getElementById('reportModal'));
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
        document.getElementById('claimForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            // Add claimant information (admin)
            formData.append('claimant_id', <?= $admin_id ?>);
            
            // Close the modal immediately
            const itemModal = bootstrap.Modal.getInstance(document.getElementById('itemModal'));
            itemModal.hide();
            
            fetch('action/submit_claim.php', {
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
                    showToast('Claim request submitted successfully!', 'success');
                    
                    // Reset form
                    this.reset();
                } else {
                    showToast('Error: ' + (data.message || 'Claim submission failed'), 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred. Please try again.', 'danger');
            });
        });
        
        // Function to update item approval status
        function updateApprovalStatus(status) {
            const itemId = document.getElementById('claimItemId').value;
            
            fetch('update_approval.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    item_id: itemId,
                    status: status
                })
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
                    showToast(`Item ${status} successfully!`, 'success');
                    
                    // Refresh page after delay to show updated status
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast('Error: ' + (data.message || 'Update failed'), 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred. Please try again.', 'danger');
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