<?php
include 'db_con.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_id = $conn->real_escape_string($_POST['loginStudentId']);
    $password = $_POST['loginPassword'];

    if (!$student_id || !$password) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit();
    }
    
    $result = $conn->query("SELECT * FROM users WHERE student_id='$student_id'");
    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        
        // Check if account is suspended
        if ($row['status'] === 'suspended') {
            echo json_encode([
                'success' => false, 
                'message' => 'Your account has been suspended due to violation of rules of the system. Please come to the SAS Office to reactivate your account.'
            ]);
            exit();
        }
        
        if (password_verify($password, $row['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['full_name'];
            $_SESSION['email'] = $row['email'];  // Store email for claim form
            
            echo json_encode(['success' => true, 'message' => 'Login successful!']);
            exit();
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid password']);
            exit();
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Student ID not found']);
        exit();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}
?>