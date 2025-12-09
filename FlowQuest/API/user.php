<?php
// api/users.php
require 'config.php';
require 'middleware.php';
$user = require_auth();
if (($user['role'] ?? '') !== 'admin') {
    http_response_code(403); echo json_encode(['error'=>'Admin only']); exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->query("SELECT u.id, u.name, u.email, r.name as role FROM users u JOIN roles r ON u.role_id=r.id ORDER BY u.created_at DESC");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} else {
    http_response_code(405); echo json_encode(['error'=>'Method not allowed']);
}
