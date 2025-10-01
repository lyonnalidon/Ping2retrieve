<?php
session_start();
require_once '../authentication/db_con.php';

$full_name = trim($_POST['full_name']);
$username = trim($_POST['username']);
$password = $_POST['password'];
$confirm_password = $_POST['confirm_password'];

// Validation
if (empty($full_name) || empty($username) || empty($password) || empty($confirm_password)) {
    $_SESSION['admin_register_error'] = "All fields are required.";
    header("Location: ../signin.php");
    exit;
}

if ($password !== $confirm_password) {
    $_SESSION['admin_register_error'] = "Passwords do not match.";
    header("Location: ../signin.php");
    exit;
}

// Check if username exists
$stmt = $conn->prepare("SELECT id FROM admins WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $_SESSION['admin_register_error'] = "Username already taken.";
    header("Location: ../signin.php");
    exit;
}
$stmt->close();

// Hash password
$hashed_password = password_hash($password, PASSWORD_BCRYPT);

// Insert new admin
$stmt = $conn->prepare("INSERT INTO admins (username, password, full_name) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $username, $hashed_password, $full_name);

if ($stmt->execute()) {
    $_SESSION['admin_register_success'] = "Account created successfully. You can now log in.";
    header("Location: ../signin.php");
} else {
    $_SESSION['admin_register_error'] = "Database error: " . $conn->error;
    header("Location: ../signin.php");
}

$stmt->close();
$conn->close();
