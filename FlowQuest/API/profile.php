<?php
// api/profile.php - Get and update current user's profile information
require 'config.php';
require 'middleware.php';

$method = $_SERVER['REQUEST_METHOD'];
$user = require_auth();
$userId = $user['sub'];

switch($method) {
    case 'GET':
        try {
            $stmt = $pdo->prepare("SELECT u.id, u.name, u.email, u.student_id, u.created_at, r.name as role_name 
                                  FROM users u 
                                  LEFT JOIN roles r ON u.role_id = r.id 
                                  WHERE u.id = ?");
            $stmt->execute([$userId]);
            $profile = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$profile) {
                http_response_code(404);
                echo json_encode(['error' => 'User not found']);
                exit;
            }
            
            echo json_encode($profile);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'PUT':
        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid JSON: ' . json_last_error_msg()]);
            exit;
        }
        
        $name = trim($data['name'] ?? '');
        $email = trim($data['email'] ?? '');
        
        // Validate required fields
        if (!$name || !$email) {
            http_response_code(400);
            echo json_encode(['error' => 'Name and email are required']);
            exit;
        }
        
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid email format']);
            exit;
        }
        
        // Check if email is already taken by another user
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $userId]);
            if ($stmt->fetch()) {
                http_response_code(409);
                echo json_encode(['error' => 'Email already in use by another account']);
                exit;
            }
            
            // Update user profile (only name and email, not role or student_id)
            $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$name, $email, $userId]);
            
            echo json_encode(['message' => 'Profile updated successfully']);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}

