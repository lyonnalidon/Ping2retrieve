<?php
session_start();
require_once '../authentication/db_con.php';

// Redirect if not logged in as admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
 	header('Location: login.php');
	exit;
}

$admin_id = $_SESSION['admin_id'];
$admin_name = $_SESSION['admin_name'];

// Filters from query params
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all'; // all | pending | approved | rejected
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';
$location_filter = isset($_GET['location']) ? trim($_GET['location']) : '';
$date_from = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
$item_status_filter = isset($_GET['item_status']) ? $_GET['item_status'] : 'all'; // all | lost | found

// Load categories for dropdown
$categories = [];
$catRes = $conn->query("SELECT DISTINCT item_category FROM items WHERE item_category IS NOT NULL AND item_category <> '' ORDER BY item_category");
if ($catRes) {
	while ($row = $catRes->fetch_assoc()) { $categories[] = $row['item_category']; }
}

// Build SQL to match claims table: id, item_id, claimant_id, claim_date, status, reason
$sql = "SELECT 
		c.id AS claim_id,
		c.item_id,
		c.claimant_id,
		c.claim_date,
		COALESCE(c.status, 'pending') AS claim_status,
		c.reason,
		i.item_name,
		i.item_category,
		i.location,
		i.image_path,
		DATE_FORMAT(i.lost_date, '%M %e, %Y') AS item_date,
		i.status AS item_status,
		u.full_name AS claimant_name,
		u.email AS claimant_email
	FROM claims c
	INNER JOIN items i ON c.item_id = i.id
	INNER JOIN users u ON c.claimant_id = u.id";

$where = [];
$params = [];
$types = '';

if ($status_filter !== 'all') {
	$where[] = "COALESCE(c.status, 'pending') = ?";
	$params[] = $status_filter;
	$types .= 's';
}

if ($search_query !== '') {
	$where[] = "(
		i.item_name LIKE ? OR i.item_category LIKE ? OR i.location LIKE ? OR
		u.full_name LIKE ? OR u.email LIKE ? OR
		c.reason LIKE ?
	)";
	$like = "%$search_query%";
	array_push($params, $like, $like, $like, $like, $like, $like);
	$types .= 'ssssss';
}

if ($category_filter !== '') {
	$where[] = "i.item_category = ?";
	$params[] = $category_filter;
	$types .= 's';
}

if ($location_filter !== '') {
	$where[] = "i.location LIKE ?";
	$params[] = "%$location_filter%";
	$types .= 's';
}

if ($item_status_filter !== 'all') {
	$where[] = "i.status = ?";
	$params[] = $item_status_filter;
	$types .= 's';
}

// Date range filter on claim_date
if ($date_from !== '' && $date_to !== '') {
	$where[] = "DATE(c.claim_date) BETWEEN ? AND ?";
	$params[] = $date_from;
	$params[] = $date_to;
	$types .= 'ss';
} elseif ($date_from !== '') {
	$where[] = "DATE(c.claim_date) >= ?";
	$params[] = $date_from;
	$types .= 's';
} elseif ($date_to !== '') {
	$where[] = "DATE(c.claim_date) <= ?";
	$params[] = $date_to;
	$types .= 's';
}

if (!empty($where)) {
	$sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY c.claim_date DESC';

$stmt = $conn->prepare($sql);
if ($stmt === false) {
	die('Error preparing query: ' . $conn->error);
}
if (!empty($params)) {
	$stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$claims = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Admin | Claim Requests</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
	<style>
		body { background:#f0f2f5; font-family: 'Poppins', sans-serif; }
		.admin-header { background: linear-gradient(120deg, #4e54c8, #8f94fb); color:#fff; padding:16px 20px; display:flex; justify-content:space-between; align-items:center; }
		.brand { display:flex; align-items:center; gap:10px; }
		.brand img { height:28px; width:auto; display:block; }
		.admin-main { display:flex; min-height: calc(100vh - 70px); }
		.sidebar { width:220px; background:#fff; box-shadow:2px 0 5px rgba(0,0,0,0.05); padding-top:16px; }
		.sidebar-menu { list-style:none; margin:0; padding:0; }
		.sidebar-menu li { padding: 14px 18px; }
		.sidebar-menu li.active, .sidebar-menu li:hover { background:#e0e7ff; border-left:4px solid #4e54c8; }
		.sidebar-menu a { color:#333; text-decoration:none; display:flex; align-items:center; }
		.sidebar-menu i { margin-right:10px; }
		.content { flex:1; padding:28px; }
		.section-title { position:relative; padding-bottom:10px; margin-bottom:20px; color:#4361ee; }
		.section-title:after { content:''; position:absolute; bottom:0; left:0; width:60px; height:4px; background:#f72585; border-radius:2px; }
		.search-bar { max-width: 100%; margin: 0 0 16px 0; }
		.badge-cap { text-transform: capitalize; }
		/* Card styles copied to match dashboard */
		.card { border:none; border-radius:12px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.08); transition: transform .3s ease, box-shadow .3s ease; height:100%; margin-bottom:25px; position:relative; }
		.card:hover { transform: translateY(-5px); box-shadow:0 6px 20px rgba(0,0,0,0.12); cursor:pointer; }
		.card-img-top { height:250px; width:100%; object-fit:cover; background-color:#f8f9fa; }
		.status-badge { position:absolute; top: 15px; right: 15px; z-index:2; font-size:.85rem; padding:5px 12px; }
		.badge-lost { background-color:#e63946; }
		.badge-found { background-color:#2a9d8f; }
		.badge-pending { background-color:#f4a261; }
		.category-badge { background-color:#6c757d; color:white; padding:4px 8px; border-radius:4px; font-size:.8rem; display:inline-block; margin-bottom:8px; }
		.claim-meta { font-size:.9rem; color:#6c757d; }
		.card-logo { position:absolute; left:12px; top:12px; background:rgba(255,255,255,0.85); border-radius:8px; padding:4px 6px; display:flex; align-items:center; gap:6px; z-index:3; }
		.card-logo img { height:18px; width:auto; display:block; }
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
				<li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
				<li class="active"><a href="claims.php"><i class="fas fa-clipboard-check"></i> Claims</a></li>
				<li><a href="manage_users.php"><i class="fas fa-users"></i> Users</a></li>
				<li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
				<li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
			</ul>
		</aside>

		<div class="content">
			<form method="GET" class="search-bar">
				<!-- Main Search Bar -->
				<div class="input-group shadow-sm mb-3">
					<input type="text" class="form-control form-control-lg" name="search" placeholder="Search claims, items, claimants..." value="<?= htmlspecialchars($search_query) ?>">
					<select class="form-select form-select-lg" name="status" style="max-width: 200px;">
						<option value="all" <?= $status_filter==='all'?'selected':'' ?>>All Status</option>
						<option value="pending" <?= $status_filter==='pending'?'selected':'' ?>>Pending</option>
						<option value="approved" <?= $status_filter==='approved'?'selected':'' ?>>Approved</option>
						<option value="rejected" <?= $status_filter==='rejected'?'selected':'' ?>>Rejected</option>
					</select>
					<button class="btn btn-primary btn-lg" type="submit"><i class="fas fa-search"></i></button>
				</div>
				
				<!-- Advanced Filters -->
				<div class="card shadow-sm mb-3">
					<div class="card-header bg-light">
						<h6 class="mb-0"><i class="fas fa-filter me-2"></i>Advanced Filters</h6>
					</div>
					<div class="card-body">
						<div class="row g-3">
							<div class="col-md-3">
								<label class="form-label small text-muted">Category</label>
								<select class="form-select" name="category">
									<option value="">All Categories</option>
									<?php foreach ($categories as $cat): ?>
										<option value="<?= htmlspecialchars($cat) ?>" <?= $category_filter===$cat?'selected':'' ?>><?= htmlspecialchars($cat) ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-md-3">
								<label class="form-label small text-muted">Item Status</label>
								<select class="form-select" name="item_status">
									<option value="all" <?= $item_status_filter==='all'?'selected':'' ?>>All Items</option>
									<option value="lost" <?= $item_status_filter==='lost'?'selected':'' ?>>Lost Items</option>
									<option value="found" <?= $item_status_filter==='found'?'selected':'' ?>>Found Items</option>
								</select>
							</div>
							<div class="col-md-3">
								<label class="form-label small text-muted">Location</label>
								<input type="text" class="form-control" name="location" placeholder="Enter location" value="<?= htmlspecialchars($location_filter) ?>">
							</div>
							<div class="col-md-3">
								<label class="form-label small text-muted">Date Range</label>
								<div class="input-group">
									<input type="date" class="form-control" name="date_from" value="<?= htmlspecialchars($date_from) ?>" placeholder="From">
									<span class="input-group-text">to</span>
									<input type="date" class="form-control" name="date_to" value="<?= htmlspecialchars($date_to) ?>" placeholder="To">
								</div>
							</div>
						</div>
						<div class="row mt-3">
							<div class="col-12">
								<button class="btn btn-primary" type="submit"><i class="fas fa-filter me-1"></i> Apply Filters</button>
								<a class="btn btn-outline-secondary ms-2" href="claims.php"><i class="fas fa-rotate me-1"></i> Reset</a>
							</div>
						</div>
					</div>
				</div>
			</form>

			<h2 class="section-title">Claims</h2>

			<?php if (empty($claims)): ?>
				<div class="alert alert-info">No claim requests found.</div>
			<?php else: ?>
				<div class="row">
					<?php foreach ($claims as $c): ?>
					<?php
						// Normalize image path to public/assets/uploads from /admin context
						$rawPath = isset($c['image_path']) ? trim($c['image_path']) : '';
						$imgPath = '';
						if ($rawPath !== '') {
							if (preg_match('~^https?://~i', $rawPath)) {
								$imgPath = $rawPath; // absolute URL
							} else {
								$clean = ltrim($rawPath, '/');
								// If path already contains public/assets/uploads, ensure ../ prefix
								if (stripos($clean, 'public/assets/uploads/') === 0) {
									$imgPath = '../' . $clean;
								} elseif (stripos($clean, 'assets/uploads/') === 0) {
									$imgPath = '../public/' . $clean;
								} elseif (strpos($clean, '/') === false) {
									// filename only
									$imgPath = '../public/assets/uploads/' . $clean;
								} else {
									// some other relative path – assume relative to public/
									$imgPath = '../public/' . $clean;
								}
							}
						}
					?>
					<div class="col-md-6 col-lg-4">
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
								<p class="claim-meta mb-1"><i class="fas fa-user me-1"></i> <?= htmlspecialchars($c['claimant_name']) ?> <span class="text-muted">(<?= htmlspecialchars($c['claimant_email']) ?>)</span></p>
								<p class="claim-meta mb-1"><i class="fas fa-calendar me-1"></i> <?= htmlspecialchars(date('M d, Y h:i A', strtotime($c['claim_date']))) ?></p>
								<p class="text-truncate" title="<?= htmlspecialchars($c['reason']) ?>"><i class="fas fa-comment me-1 text-warning"></i> <?= htmlspecialchars($c['reason']) ?></p>
							</div>
							<div class="card-footer bg-white border-0 d-flex justify-content-between align-items-center">
								<a href="#" class="btn btn-sm btn-outline-primary" onclick="showItemDetails(<?= (int)$c['item_id'] ?>); return false;"><i class="fas fa-eye me-1"></i> Details</a>
								<?php if ($c['claim_status'] === 'pending'): ?>
									<div class="btn-group">
										<button class="btn btn-sm btn-success" onclick="updateClaimStatus(<?= (int)$c['claim_id'] ?>, 'approved')" title="Approve Claim">
											<i class="fas fa-check me-1"></i> Approve
										</button>
										<button class="btn btn-sm btn-danger" onclick="updateClaimStatus(<?= (int)$c['claim_id'] ?>, 'rejected')" title="Reject Claim">
											<i class="fas fa-times me-1"></i> Reject
										</button>
									</div>
								<?php elseif ($c['claim_status'] === 'approved'): ?>
									<span class="badge bg-success"><i class="fas fa-check me-1"></i> Approved</span>
								<?php else: ?>
									<span class="badge bg-danger"><i class="fas fa-times me-1"></i> Rejected</span>
								<?php endif; ?>
							</div>
						</div>
					</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</main>

	<!-- Minimal item modal (reuse existing dashboard modal if present) -->
	<div class="modal fade" id="itemModal" tabindex="-1" aria-hidden="true">
		<div class="modal-dialog modal-lg">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title" id="itemName">Item Details</h5>
					<span class="badge rounded-pill ms-2" id="itemStatusBadge"></span>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>
				<div class="modal-body">
					<div id="itemImageContainer" class="mb-3 text-center">
						<!-- Image will be loaded here -->
					</div>
					<div class="row">
						<div class="col-md-6">
							<div class="mb-3">
								<strong><i class="fas fa-tag me-2 text-primary"></i>Category:</strong>
								<span id="itemCategory" class="ms-2">-</span>
							</div>
							<div class="mb-3">
								<strong><i class="fas fa-map-marker-alt me-2 text-primary"></i>Location:</strong>
								<span id="itemLocation" class="ms-2">-</span>
							</div>
							<div class="mb-3">
								<strong><i class="fas fa-calendar me-2 text-primary"></i>Date:</strong>
								<span id="itemDate" class="ms-2">-</span>
							</div>
						</div>
						<div class="col-md-6">
							<div class="mb-3">
								<strong><i class="fas fa-user me-2 text-primary"></i>Reported By:</strong>
								<span id="reporterName" class="ms-2">-</span>
							</div>
							<div class="mb-3">
								<strong><i class="fas fa-envelope me-2 text-primary"></i>Contact:</strong>
								<span id="contactInfo" class="ms-2">-</span>
							</div>
							<div class="mb-3">
								<strong><i class="fas fa-check-circle me-2 text-primary"></i>Approval Status:</strong>
								<span id="approvalStatus" class="ms-2">-</span>
							</div>
						</div>
					</div>
					<div class="mt-3">
						<strong><i class="fas fa-info-circle me-2 text-primary"></i>Item Description:</strong>
						<div id="itemDescription" class="mt-2 p-3 bg-light rounded">-</div>
					</div>
					<div class="mt-3">
						<strong><i class="fas fa-comment me-2 text-warning"></i><span id="reasonLabel">Claimant's Reason:</span></strong>
						<div id="claimantReason" class="mt-2 p-3 bg-warning bg-opacity-10 rounded">-</div>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
				</div>
			</div>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
	<script>
	function showItemDetails(itemId) {
		// Show loading state
		document.getElementById('itemName').textContent = 'Loading...';
		document.getElementById('itemImageContainer').innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin fa-2x"></i><p>Loading item details...</p></div>';
		
		// Fetch item details
		fetch('action/get_item_details.php?id=' + itemId)
			.then(response => {
				if (!response.ok) {
					throw new Error('Network response was not ok');
				}
				return response.json();
			})
			.then(data => {
				if (!data.success) {
					throw new Error(data.message || 'Failed to load item details');
				}
				
				// Update modal content with item details
				document.getElementById('itemName').textContent = data.item_name;
				
				// Set status badge
				const badge = document.getElementById('itemStatusBadge');
				badge.textContent = data.status.charAt(0).toUpperCase() + data.status.slice(1);
				badge.className = 'badge rounded-pill ms-2 ' + (data.status === 'lost' ? 'bg-danger' : 'bg-success');
				
				// Handle image path
				let imgSrc = '';
				if (data.image_path) {
					const rawPath = data.image_path.trim();
					if (rawPath.startsWith('http://') || rawPath.startsWith('https://')) {
						imgSrc = rawPath; // absolute URL
					} else {
						const clean = rawPath.replace(/^\//, '');
						if (clean.startsWith('public/assets/uploads/')) {
							imgSrc = '../' + clean;
						} else if (clean.startsWith('assets/uploads/')) {
							imgSrc = '../public/' + clean;
						} else if (clean.indexOf('/') === -1) {
							imgSrc = '../public/assets/uploads/' + clean; // filename only
						} else {
							imgSrc = '../public/' + clean; // other relative path
						}
					}
				}
				
				// Set image with fixed size
				const imgContainer = document.getElementById('itemImageContainer');
				if (imgSrc) {
					imgContainer.innerHTML = `<img src="${imgSrc}" class="img-fluid rounded" alt="Item Image" style="height: 300px; width: 100%; object-fit: cover;" onerror="this.onerror=null;this.src='../assets/no-image.png';">`;
				} else {
					imgContainer.innerHTML = `<img src="../assets/no-image.png" class="img-fluid rounded" alt="No Image" style="height: 300px; width: 100%; object-fit: cover;">`;
				}
				
				// Set other item details
				document.getElementById('itemCategory').textContent = data.item_category || 'N/A';
				document.getElementById('itemLocation').textContent = data.location || 'N/A';
				document.getElementById('itemDate').textContent = data.formatted_date || 'N/A';
				document.getElementById('reporterName').textContent = data.reporter_name || 'N/A';
				document.getElementById('contactInfo').textContent = data.contact_info || 'N/A';
				document.getElementById('approvalStatus').textContent = data.approval_status || 'N/A';
				document.getElementById('itemDescription').textContent = data.description || 'No description available';
				
				// Set the reason label based on item status
				const reasonLabel = document.getElementById('reasonLabel');
				if (data.status === 'lost') {
					reasonLabel.textContent = "Founder's Report/Details:";
				} else {
					reasonLabel.textContent = "Claimant's Reason:";
				}
				
				// Now fetch claim details to get the reason
				return fetch('action/get_claim_details.php?item_id=' + itemId);
			})
			.then(response => {
				if (!response.ok) {
					throw new Error('Failed to fetch claim details');
				}
				return response.json();
			})
			.then(claimData => {
				if (claimData.success && claimData.claim) {
					document.getElementById('claimantReason').textContent = claimData.claim.reason || 'No reason provided';
					// The reasonLabel is now set by the item details fetch, so no need to change it here.
				} else {
					document.getElementById('claimantReason').textContent = 'No claim details available';
					// The reasonLabel is now set by the item details fetch, so no need to change it here.
				}
				
				// Show the modal
				const modal = new bootstrap.Modal(document.getElementById('itemModal'));
				modal.show();
			})
			.catch(error => {
				console.error('Error:', error);
				document.getElementById('itemName').textContent = 'Error';
				document.getElementById('itemImageContainer').innerHTML = '<div class="alert alert-danger">Failed to load item details: ' + error.message + '</div>';
				document.getElementById('claimantReason').textContent = 'Failed to load claim details';
				// The reasonLabel is now set by the item details fetch, so no need to change it here.
				const modal = new bootstrap.Modal(document.getElementById('itemModal'));
				modal.show();
			});
	}

	function updateClaimStatus(claimId, status) {
		if (!confirm('Are you sure you want to ' + status + ' this claim?')) {
			return;
		}
		
		fetch('action/update_claim_status.php', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ claim_id: claimId, status: status })
		})
		.then(response => {
			if (!response.ok) {
				throw new Error('Network response was not ok');
			}
			return response.json();
		})
		.then(data => {
			if (data.success) {
				alert('Claim status updated successfully!');
				location.reload();
			} else {
				alert('Error: ' + (data.message || 'Failed to update claim status'));
			}
		})
		.catch(error => {
			console.error('Error:', error);
			alert('Failed to update claim status: ' + error.message);
		});
	}
	</script>
</body>
</html>
