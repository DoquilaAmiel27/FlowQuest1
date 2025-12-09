<?php
// api/auth.php
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors, we'll handle them
ini_set('log_errors', 1);

// Handle CORS preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: POST, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
    http_response_code(200);
    exit;
}

// Check request method BEFORE requiring other files
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method !== 'POST' && $method !== 'OPTIONS') {
    header("Content-Type: application/json; charset=UTF-8");
    http_response_code(405);
    echo json_encode([
        'error' => 'Method not allowed. Use POST.',
        'received_method' => $method
    ]);
    exit;
}

// Set JSON header first to prevent any HTML output
header("Content-Type: application/json; charset=UTF-8");

require 'config.php';
require 'jwt.php';

$rawInput = file_get_contents('php://input');

// Check if input is empty
if (empty($rawInput)) {
    // Try to get from $_POST as fallback (though shouldn't be needed for JSON)
    if (!empty($_POST)) {
        $data = $_POST;
    } else {
        http_response_code(400);
        echo json_encode([
            'error' => 'Empty request body',
            'method' => $_SERVER['REQUEST_METHOD'],
            'content_type' => $_SERVER['CONTENT_TYPE'] ?? 'not set',
            'note' => 'Make sure Content-Type is application/json and body contains JSON data'
        ]);
        exit;
    }
} else {
    $data = json_decode($rawInput, true);
    
    // Check for JSON decode errors
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode([
            'error' => 'Invalid JSON',
            'details' => json_last_error_msg(),
            'received' => substr($rawInput, 0, 200) // First 200 chars for debugging
        ]);
        exit;
    }
}

if (!$data || !is_array($data)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request data', 'data' => $data]);
    exit;
}

$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

if (empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode(['error' => 'Email and password are required']);
    exit;
}

try {
    // First, try to find user with role join - include role_id in SELECT
    $stmt = $pdo->prepare("SELECT u.id, u.name, u.email, u.password, u.role_id, r.name as role_name FROM users u LEFT JOIN roles r ON u.role_id=r.id WHERE LOWER(TRIM(u.email)) = LOWER(?)");
    $stmt->execute([trim($email)]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // If no user found, return error
    if (!$user) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials', 'message' => 'User not found']);
        exit;
    }
    
    // If user has no role, try to get role separately
    if (empty($user['role_name']) && !empty($user['role_id'])) {
        $stmt = $pdo->prepare("SELECT name FROM roles WHERE id = ?");
        $stmt->execute([$user['role_id']]);
        $role = $stmt->fetch(PDO::FETCH_ASSOC);
        $user['role_name'] = $role['name'] ?? 'student';
    } elseif (empty($user['role_name'])) {
        // Default to student if no role assigned
        $user['role_name'] = 'student';
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    exit;
}

// Verify password
if (!password_verify($password, $user['password'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid credentials']);
    exit;
}

// Normalize role name to lowercase for consistency
$roleName = strtolower(trim($user['role_name'] ?? 'student'));

// Ensure admin/staff roles are properly identified and normalized
if (in_array($roleName, ['admin', 'administrator', 'staff']) || 
    stripos($roleName, 'admin') !== false || 
    stripos($roleName, 'staff') !== false) {
    // Normalize all admin variations to 'admin' for consistency
    $roleName = 'admin';
} elseif (in_array($roleName, ['user', 'student'])) {
    // Keep user/student as is
    $roleName = $roleName;
} else {
    // Unknown role - default to student
    $roleName = 'student';
}

// create token
$payload = [
    'sub' => $user['id'],
    'email' => $user['email'],
    'name' => $user['name'],
    'role' => $roleName
];

// Log role for debugging (remove in production)
error_log("Login - User: {$user['email']}, Role: {$roleName}, Original role_name: " . ($user['role_name'] ?? 'null'));

try {
    $token = JWTAuth::generate($payload, 60*24); // 24 days? careful — parameter is minutes in our helper. default fine.
    echo json_encode(['token' => $token, 'user' => $payload]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Token generation failed: ' . $e->getMessage()]);
    exit;
}
