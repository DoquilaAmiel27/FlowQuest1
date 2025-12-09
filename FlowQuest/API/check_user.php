<?php
// Quick script to check if a user exists
// Usage: check_user.php?email=admin@gmail.com

header("Content-Type: application/json; charset=UTF-8");
require 'config.php';

$email = trim($_GET['email'] ?? '');

if (empty($email)) {
    echo json_encode(['error' => 'Email parameter required', 'usage' => 'check_user.php?email=admin@gmail.com']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT u.id, u.name, u.email, u.role_id, r.name as role_name FROM users u LEFT JOIN roles r ON u.role_id=r.id WHERE LOWER(TRIM(u.email)) = LOWER(?)");
    $stmt->execute([trim($email)]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo json_encode([
            'found' => true,
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role_id' => $user['role_id'],
                'role_name' => $user['role_name'] ?? 'NO ROLE'
            ],
            'message' => 'User exists. Use create_admin.php to update password if needed.'
        ], JSON_PRETTY_PRINT);
    } else {
        echo json_encode([
            'found' => false,
            'email' => $email,
            'message' => 'User not found. Use create_admin.php to create this user.',
            'create_url' => 'create_admin.php?email=' . urlencode($email) . '&password=YOUR_PASSWORD'
        ], JSON_PRETTY_PRINT);
    }
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}

