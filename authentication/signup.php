<?php
include 'db_con.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = $conn->real_escape_string($_POST['signupName']);
    $email = $conn->real_escape_string($_POST['signupEmail']);
    $student_id = $conn->real_escape_string($_POST['studentId']);
    $password = $_POST['signupPassword'];
    $confirm_password = $_POST['signupConfirm'];
    $terms = isset($_POST['terms']) ? 1 : 0;

    // Validate required fields
    if (!$full_name || !$email || !$student_id || !$password || !$confirm_password) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit();
    }
    
    if (!$terms) {
        echo json_encode(['success' => false, 'message' => 'You must agree to the Terms of Service and Privacy Policy.']);
        exit();
    }
    
    if ($password !== $confirm_password) {
        echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
        exit();
    }
    
    // Check for unique email and student ID
    $check = $conn->query("SELECT id FROM users WHERE email='$email' OR student_id='$student_id'");
    if ($check->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Email or Student ID already exists!']);
        exit();
    }
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert user
    $sql = "INSERT INTO users (full_name, email, student_id, password, status) VALUES ('$full_name', '$email', '$student_id', '$hashed_password', 'active')";
    if ($conn->query($sql)) {
        echo json_encode(['success' => true, 'message' => 'Account created successfully! Please sign in.']);
        exit();
    } else {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
        exit();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}
?>