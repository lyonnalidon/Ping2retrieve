<?php
$servername = "localhost";
$username = "root"; // default for XAMPP
$password = "";     // default for XAMPP
$dbname = "ping2retrieve_db";

// Create server connection (without selecting DB first)
$conn = new mysqli($servername, $username, $password);
if ($conn->connect_error) {
	die("Connection failed: " . $conn->connect_error);
}

// Ensure database exists
if (!$conn->select_db($dbname)) {
	$conn->query("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
	if (!$conn->select_db($dbname)) {
		die("Database '$dbname' does not exist and could not be created.");
	}
}

// Set charset
$conn->set_charset("utf8mb4");
?>