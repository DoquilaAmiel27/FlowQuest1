<?php
// Test script to verify admin login
// Usage: test_login.php?email=admin1@gmail.com&password=YOUR_PASSWORD
// DELETE THIS FILE AFTER TESTING

header("Content-Type: application/json; charset=UTF-8");
require 'config.php';

$email = trim($_GET['email'] ?? 'admin1@gmail.com');
$testPassword = $_GET['password'] ?? '';

if (empty($testPassword)) {
    echo json_encode([
        'error' => 'Password required',
        'usage' => 'test_login.php?email=admin1@gmail.com&password=YOUR_PASSWORD'
    ]);
    exit;
}

try {
    // Find user
    $stmt = $pdo->prepare("SELECT u.id, u.name, u.email, u.password, u.role_id, r.name as role_name FROM users u LEFT JOIN roles r ON u.role_id=r.id WHERE LOWER(TRIM(u.email)) = LOWER(?)");
    $stmt->execute([trim($email)]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo json_encode(['error' => 'User not found', 'email' => $email]);
        exit;
    }
    
    // Get role if missing
    if (empty($user['role_name']) && !empty($user['role_id'])) {
        $stmt = $pdo->prepare("SELECT name FROM roles WHERE id = ?");
        $stmt->execute([$user['role_id']]);
        $role = $stmt->fetch(PDO::FETCH_ASSOC);
        $user['role_name'] = $role['name'] ?? 'student';
    }
    
    // Test password verification
    $passwordMatch = password_verify($testPassword, $user['password']);
    $passwordInfo = password_get_info($user['password']);
    
    // Show results
    echo json_encode([
        'user_found' => true,
        'user_id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role_id' => $user['role_id'],
        'role_name' => $user['role_name'],
        'password_test' => [
            'provided_password' => $testPassword,
            'password_matches' => $passwordMatch,
            'password_is_hashed' => $passwordInfo['algo'] !== null,
            'hash_algorithm' => $passwordInfo['algoName'] ?? 'unknown'
        ],
        'login_will_work' => $passwordMatch,
        'redirect_will_go_to' => (strtolower($user['role_name']) === 'user' || strtolower($user['role_name']) === 'student') ? 'user_dashboard.html' : 'admin_dashboard.html'
    ], JSON_PRETTY_PRINT);
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}

