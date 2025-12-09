<?php
// api/register.php
require 'config.php';

$data = json_decode(file_get_contents('php://input'), true);
if (!$data) { http_response_code(400); echo json_encode(['error'=>'Invalid JSON']); exit; }

$name = trim($data['name'] ?? '');
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$student_id = trim($data['student_id'] ?? '');

// basic validation
if (!$name || !$email || !$password || !$student_id) {
    http_response_code(400); echo json_encode(['error'=>'Missing required fields. Name, email, password, and student ID are required.']); exit;
}

// default role is student
$roleId = $pdo->prepare("SELECT id FROM roles WHERE name=?");
$roleId->execute(['student']);
$role = $roleId->fetch(PDO::FETCH_ASSOC);
$role_id = $role ? $role['id'] : 1;

$hash = password_hash($password, PASSWORD_BCRYPT);

try {
    $stmt = $pdo->prepare("INSERT INTO users (role_id, student_id, name, email, password) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$role_id, $student_id, $name, $email, $hash]);
    http_response_code(201);
    echo json_encode(['message'=>'User registered']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error'=>'Registration failed: ' . $e->getMessage()]);
}
