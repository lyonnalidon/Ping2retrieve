<?php
session_start();
require_once 'db_con.php';

$username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_STRING);
$password = $_POST['password'];

if (empty($username) || empty($password)) {
    $_SESSION['admin_login_error'] = 'Please enter both username and password.';
    header("Location: ../login.php.php");
    exit;
}

// Use mysqli prepared statement
$stmt = $conn->prepare("SELECT id, username, password, full_name FROM admins WHERE username = ?");
$stmt->bind_param('s', $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows === 1) {
    $admin = $result->fetch_assoc();

    if (password_verify($password, $admin['password'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['full_name'];
        $_SESSION['admin_username'] = $admin['username'];

        header("Location: ../dashboard.php");
        exit;
    }
}

$_SESSION['admin_login_error'] = 'Invalid username or password.';
header("Location: ../login.php");
exit;