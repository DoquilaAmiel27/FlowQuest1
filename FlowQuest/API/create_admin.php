<?php
// Helper script to create/update an admin user
// Usage: Access via browser: http://localhost/FlowQuest/API/create_admin.php?email=your@email.com&password=yourpassword
// WARNING: Delete this file after fixing admin user for security

header("Content-Type: application/json; charset=UTF-8");
require 'config.php';

// Get parameters from GET or POST
$name = trim($_REQUEST['name'] ?? '');
$email = trim($_REQUEST['email'] ?? '');
$password = $_REQUEST['password'] ?? '';

if (empty($email) || empty($password)) {
    echo json_encode([
        'error' => 'Email and password are required',
        'usage' => 'Add ?email=your@email.com&password=yourpassword to the URL',
        'example' => 'create_admin.php?email=admin@example.com&password=admin123'
    ]);
    exit;
}

if (empty($name)) {
    $name = 'Admin User';
}

// Hash the password
$hash = password_hash($password, PASSWORD_BCRYPT);

try {
    // Get admin role ID - try multiple variations
    $stmt = $pdo->prepare("SELECT id, name FROM roles WHERE LOWER(name) IN ('admin', 'administrator', 'staff') ORDER BY CASE WHEN LOWER(name) = 'admin' THEN 1 WHEN LOWER(name) = 'administrator' THEN 2 ELSE 3 END LIMIT 1");
    $stmt->execute();
    $role = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$role) {
        // List all available roles
        $allRoles = $pdo->query("SELECT id, name FROM roles")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode([
            'error' => 'No admin role found',
            'available_roles' => $allRoles,
            'note' => 'Please create an "admin" role in the database first'
        ]);
        exit;
    }
    
    $role_id = $role['id'];
    $role_name = $role['name'];
    
    // Check if user already exists
    $stmt = $pdo->prepare("SELECT id, name, email, role_id, password FROM users WHERE LOWER(email) = LOWER(?)");
    $stmt->execute([$email]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        // Check if password is already hashed
        $passwordInfo = password_get_info($existing['password']);
        $isAlreadyHashed = $passwordInfo['algo'] !== null;
        
        // Update existing user to admin with new password
        $stmt = $pdo->prepare("UPDATE users SET role_id = ?, password = ?, name = ? WHERE id = ?");
        $stmt->execute([$role_id, $hash, $name, $existing['id']]);
        
        echo json_encode([
            'message' => 'Admin user updated successfully',
            'email' => $email,
            'password_set' => $password,
            'role_assigned' => $role_name,
            'previous_password_was_hashed' => $isAlreadyHashed,
            'note' => 'You can now login with this email and password'
        ], JSON_PRETTY_PRINT);
    } else {
        // Create new admin user
        $stmt = $pdo->prepare("INSERT INTO users (role_id, name, email, password) VALUES (?, ?, ?, ?)");
        $stmt->execute([$role_id, $name, $email, $hash]);
        echo json_encode([
            'message' => 'Admin user created successfully',
            'email' => $email,
            'password_set' => $password,
            'role_assigned' => $role_name,
            'note' => 'You can now login with this email and password'
        ], JSON_PRETTY_PRINT);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to create/update admin: ' . $e->getMessage()]);
}

