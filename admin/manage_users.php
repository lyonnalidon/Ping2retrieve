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

// Handle user actions
$message = '';
$message_type = '';

if (isset($_GET['suspend_id'])) {
    $id = intval($_GET['suspend_id']);
    $stmt = $conn->prepare("UPDATE users SET status = 'suspended' WHERE id = ?");
    $stmt->bind_param('i', $id);
    if ($stmt->execute()) {
        $message = 'User suspended successfully!';
        $message_type = 'success';
    } else {
        $message = 'Error suspending user!';
        $message_type = 'danger';
    }
}

if (isset($_GET['activate_id'])) {
    $id = intval($_GET['activate_id']);
    $stmt = $conn->prepare("UPDATE users SET status = 'active' WHERE id = ?");
    $stmt->bind_param('i', $id);
    if ($stmt->execute()) {
        $message = 'User activated successfully!';
        $message_type = 'success';
    } else {
        $message = 'Error activating user!';
        $message_type = 'danger';
    }
}

if (isset($_POST['update_email'])) {
    $id = intval($_POST['user_id']);
    $email = $conn->real_escape_string($_POST['email']);
    $stmt = $conn->prepare("UPDATE users SET email = ? WHERE id = ?");
    $stmt->bind_param('si', $email, $id);
    if ($stmt->execute()) {
        $message = 'Email updated successfully!';
        $message_type = 'success';
    } else {
        $message = 'Error updating email!';
        $message_type = 'danger';
    }
}

if (isset($_POST['update_password'])) {
    $id = intval($_POST['user_id']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->bind_param('si', $password, $id);
    if ($stmt->execute()) {
        $message = 'Password updated successfully!';
        $message_type = 'success';
    } else {
        $message = 'Error updating password!';
        $message_type = 'danger';
    }
}

// Fetch all users with proper error handling
$sql = "SELECT id, student_id, full_name, email, status, created_at FROM users ORDER BY created_at DESC";
$result = $conn->query($sql);
if (!$result) {
    die('Error fetching users: ' . $conn->error);
}
$users = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin | Manage Users</title>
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
        .table-card { border:none; border-radius:12px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.08); }
        .table thead th { background:#4e54c8; color:white; border:none; padding:15px; font-weight:500; }
        .table tbody td { padding:15px; vertical-align:middle; border-color:#e9ecef; }
        .table tbody tr:hover { background-color:#f8f9fa; }
        .status-badge { padding:6px 12px; border-radius:20px; font-size:0.8rem; font-weight:500; }
        .status-active { background-color:#d4edda; color:#155724; }
        .status-suspended { background-color:#f8d7da; color:#721c24; }
        .btn-action { padding:6px 12px; font-size:0.8rem; border-radius:6px; border:none; margin:2px; }
        .btn-suspend { background-color:#dc3545; color:white; }
        .btn-activate { background-color:#28a745; color:white; }
        .btn-edit { background-color:#17a2b8; color:white; }
        .form-inline { display:inline-flex; gap:5px; align-items:center; }
        .form-inline input { padding:6px 10px; border:1px solid #ced4da; border-radius:4px; font-size:0.8rem; }
    </style>
</head>
<body>
    <header class="admin-header">
        <div class="brand">
            <img src="../assets/logo.png" alt="Ping2Retrieve Logo" onerror="this.style.display='none'">
            <h1 class="h5 m-0"><i class="fas fa-users me-2"></i>Manage Users</h1>
        </div>
        <nav class="admin-nav">
            <ul class="list-unstyled d-flex m-0">
                <li class="me-3"><a href="#" class="text-white text-decoration-none"><i class="fas fa-user"></i> <?= htmlspecialchars($admin_name) ?></a></li>
                <li><a href="authentication/logout.php" class="text-white text-decoration-none"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </header>

    <main class="admin-main">
        <aside class="sidebar">
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="claims.php"><i class="fas fa-clipboard-check"></i> Claims</a></li>
                <li class="active"><a href="manage_users.php"><i class="fas fa-users"></i> Users</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            </ul>
        </aside>

        <div class="content">
            <?php if ($message): ?>
                <div class="alert alert-<?= $message_type ?> alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <h2 class="section-title">User Management</h2>

            <div class="table-card">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Student ID</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Joined Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">No users found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><strong>#<?= $user['id'] ?></strong></td>
                                        <td><?= htmlspecialchars($user['student_id']) ?></td>
                                        <td><?= htmlspecialchars($user['full_name']) ?></td>
                                        <td><?= htmlspecialchars($user['email']) ?></td>
                                        <td>
                                            <span class="status-badge <?= $user['status'] === 'active' ? 'status-active' : 'status-suspended' ?>">
                                                <?= ucfirst($user['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                                        <td>
                                            <?php if ($user['status'] === 'active'): ?>
                                                <button class="btn-action btn-suspend" onclick="confirmAction('Suspend <?= htmlspecialchars($user['full_name']) ?>?', 'manage_users.php?suspend_id=<?= $user['id'] ?>')">
                                                    <i class="fas fa-ban me-1"></i> Suspend
                                                </button>
                                            <?php else: ?>
                                                <button class="btn-action btn-activate" onclick="confirmAction('Activate <?= htmlspecialchars($user['full_name']) ?>?', 'manage_users.php?activate_id=<?= $user['id'] ?>')">
                                                    <i class="fas fa-check me-1"></i> Activate
                                                </button>
                                            <?php endif; ?>
                                            
                                            <button class="btn-action btn-edit" onclick="showEditModal(<?= $user['id'] ?>, '<?= htmlspecialchars($user['email']) ?>', '<?= htmlspecialchars($user['full_name']) ?>')">
                                                <i class="fas fa-edit me-1"></i> Edit
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="editUserForm" method="POST">
                        <input type="hidden" id="editUserId" name="user_id">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="editUserName" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" id="editUserEmail" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Password (leave blank to keep current)</label>
                            <input type="password" class="form-control" name="password" minlength="6">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="editUserForm" class="btn btn-primary">Update User</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmAction(message, url) {
            if (confirm(message)) {
                window.location.href = url;
            }
        }

        function showEditModal(userId, userEmail, userName) {
            document.getElementById('editUserId').value = userId;
            document.getElementById('editUserEmail').value = userEmail;
            document.getElementById('editUserName').value = userName;
            new bootstrap.Modal(document.getElementById('editUserModal')).show();
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>
