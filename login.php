<?php
require_once 'config.php';
session_start();

header('Content-Type: application/json');

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get form data
$username = isset($_POST['username']) ? trim($_POST['username']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

// Validation
if (empty($username) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Please enter username and password', 'type' => 'warning']);
    exit;
}

// Query to get user by username
$query = "SELECT id, username, hashed_password FROM users WHERE username = ?";
$stmt = $conn->prepare($query);

if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit;
}

$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

// Check if user exists
if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'User Not Found', 'type' => 'warning']);
    $stmt->close();
    exit;
}

// Fetch user data
$user = $result->fetch_assoc();
$stmt->close();

// Verify password using password_verify
if (password_verify($password, $user['hashed_password'])) {
    // Password is correct - create session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    
    echo json_encode(['success' => true, 'message' => 'Login Successful', 'username' => $user['username']]);
} else {
    // Password is incorrect
    echo json_encode(['success' => false, 'message' => 'Incorrect Password', 'type' => 'error']);
}

$conn->close();
?>
