<?php
require_once 'config.php';

header('Content-Type: application/json');

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get form data
$username = isset($_POST['username']) ? trim($_POST['username']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$confirmPassword = isset($_POST['confirmPassword']) ? $_POST['confirmPassword'] : '';

// Validation
$errors = [];

if (empty($username)) {
    $errors[] = 'Username cannot be empty';
}

if (strlen($username) < 3) {
    $errors[] = 'Username must be at least 3 characters';
}

if (strlen($username) > 50) {
    $errors[] = 'Username must not exceed 50 characters';
}

if (empty($password)) {
    $errors[] = 'Password cannot be empty';
}

if (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters';
}

if ($password !== $confirmPassword) {
    $errors[] = 'Passwords do not match';
}

// If there are validation errors, return them
if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
    exit;
}

// Check if username already exists
$check_query = "SELECT username FROM users WHERE username = ?";
$stmt = $conn->prepare($check_query);

if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit;
}

$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Username already exists']);
    $stmt->close();
    exit;
}

$stmt->close();

// Hash password using bcrypt
$hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

// Insert user into database
$insert_query = "INSERT INTO users (username, hashed_password, created_at) VALUES (?, ?, NOW())";
$stmt = $conn->prepare($insert_query);

if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit;
}

$stmt->bind_param("ss", $username, $hashedPassword);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Account created successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error creating account: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
