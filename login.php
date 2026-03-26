<?php
require_once 'config.php';
session_start();

header('Content-Type: application/json');

// Configuration
define('MAX_ATTEMPTS', 3);
define('LOCKOUT_MINUTES', 15);

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get client IP address
function getClientIP() {
    $ip = '';
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    return $ip;
}

$client_ip = getClientIP();

// Check if IP is locked out
$lock_query = "SELECT locked_until FROM login_attempts WHERE ip_address = ? AND locked_until IS NOT NULL AND locked_until > NOW()";
$lock_stmt = $conn->prepare($lock_query);
$lock_stmt->bind_param("s", $client_ip);
$lock_stmt->execute();
$lock_result = $lock_stmt->get_result();

if ($lock_result->num_rows > 0) {
    $lock_row = $lock_result->fetch_assoc();
    $locked_until = new DateTime($lock_row['locked_until']);
    $now = new DateTime();
    $minutes_left = $locked_until->diff($now)->i;
    
    echo json_encode(['success' => false, 'message' => 'Too many failed attempts. Please try again after ' . $minutes_left . ' minutes.', 'type' => 'error']);
    $lock_stmt->close();
    $conn->close();
    exit;
}
$lock_stmt->close();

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
    // User not found - record failed attempt
    $attempt_query = "INSERT INTO login_attempts (ip_address, attempts, last_attempt) VALUES (?, 1, NOW()) 
                      ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_attempt = NOW()";
    $attempt_stmt = $conn->prepare($attempt_query);
    $attempt_stmt->bind_param("s", $client_ip);
    $attempt_stmt->execute();
    $attempt_stmt->close();
    
    // Check if max attempts reached
    $count_query = "SELECT attempts FROM login_attempts WHERE ip_address = ?";
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->bind_param("s", $client_ip);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    
    if ($count_result->num_rows > 0) {
        $count_row = $count_result->fetch_assoc();
        if ($count_row['attempts'] >= MAX_ATTEMPTS) {
            // Lock the IP
            $lock_update = "UPDATE login_attempts SET locked_until = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE ip_address = ?";
            $lock_update_stmt = $conn->prepare($lock_update);
            $lock_update_stmt->bind_param("is", LOCKOUT_MINUTES, $client_ip);
            $lock_update_stmt->execute();
            $lock_update_stmt->close();
            
            echo json_encode(['success' => false, 'message' => 'The username or password is incorrect.', 'type' => 'error']);
            $count_stmt->close();
            $stmt->close();
            $conn->close();
            exit;
        }
    }
    $count_stmt->close();
    
    // Generic error message - don't reveal if username exists
    echo json_encode(['success' => false, 'message' => 'The username or password is incorrect.', 'type' => 'error']);
    $stmt->close();
    exit;
}

// Fetch user data
$user = $result->fetch_assoc();
$stmt->close();

// Verify password using password_verify
if (password_verify($password, $user['hashed_password'])) {
    // Password is correct - reset failed attempts and create session
    $reset_query = "DELETE FROM login_attempts WHERE ip_address = ?";
    $reset_stmt = $conn->prepare($reset_query);
    $reset_stmt->bind_param("s", $client_ip);
    $reset_stmt->execute();
    $reset_stmt->close();
    
    // Create session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    
    echo json_encode(['success' => true, 'message' => 'Login Successful', 'username' => $user['username']]);
} else {
    // Password is incorrect - record failed attempt
    $attempt_query = "INSERT INTO login_attempts (ip_address, attempts, last_attempt) VALUES (?, 1, NOW()) 
                      ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_attempt = NOW()";
    $attempt_stmt = $conn->prepare($attempt_query);
    $attempt_stmt->bind_param("s", $client_ip);
    $attempt_stmt->execute();
    $attempt_stmt->close();
    
    // Check if max attempts reached
    $count_query = "SELECT attempts FROM login_attempts WHERE ip_address = ?";
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->bind_param("s", $client_ip);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    
    if ($count_result->num_rows > 0) {
        $count_row = $count_result->fetch_assoc();
        $attempts_left = MAX_ATTEMPTS - $count_row['attempts'];
        
        if ($count_row['attempts'] >= MAX_ATTEMPTS) {
            // Lock the IP
            $lock_update = "UPDATE login_attempts SET locked_until = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE ip_address = ?";
            $lock_update_stmt = $conn->prepare($lock_update);
            $lock_update_stmt->bind_param("is", LOCKOUT_MINUTES, $client_ip);
            $lock_update_stmt->execute();
            $lock_update_stmt->close();
            
            echo json_encode(['success' => false, 'message' => 'The username or password is incorrect.', 'type' => 'error']);
            $count_stmt->close();
            $conn->close();
            exit;
        }
        
        // Generic error message with attempts left
        echo json_encode(['success' => false, 'message' => 'The username or password is incorrect. Attempts remaining: ' . max(0, $attempts_left), 'type' => 'error']);
        $count_stmt->close();
        $conn->close();
        exit;
    }
    
    // Generic error message
    echo json_encode(['success' => false, 'message' => 'The username or password is incorrect.', 'type' => 'error']);
}

$conn->close();
?>

