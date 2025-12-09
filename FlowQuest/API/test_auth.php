<?php
// Test script to check admin user and authentication
// DELETE THIS FILE AFTER TESTING

require 'config.php';

header("Content-Type: application/json; charset=UTF-8");

$email = $_GET['email'] ?? 'admin@gmail.com';

try {
    // Check if user exists
    $stmt = $pdo->prepare("SELECT u.id, u.name, u.email, u.password, u.role_id, r.name as role_name FROM users u LEFT JOIN roles r ON u.role_id=r.id WHERE LOWER(TRIM(u.email)) = LOWER(?)");
    $stmt->execute([trim($email)]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo json_encode(['error' => 'User not found', 'email' => $email]);
        exit;
    }
    
    // Check password hash format
    $passwordHash = $user['password'];
    $isHashed = password_get_info($passwordHash)['algo'] !== null;
    
    // Get all roles
    $roles = $pdo->query("SELECT id, name FROM roles")->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'user_found' => true,
        'user_id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role_id' => $user['role_id'],
        'role_name' => $user['role_name'] ?? 'NO ROLE ASSIGNED',
        'password_is_hashed' => $isHashed,
        'password_hash_info' => password_get_info($passwordHash),
        'all_roles' => $roles,
        'note' => 'If role_name is null, the user needs a role assigned'
    ], JSON_PRETTY_PRINT);
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}

