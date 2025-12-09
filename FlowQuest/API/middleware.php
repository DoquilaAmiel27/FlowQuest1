<?php
// api/middleware.php
require 'jwt.php';

function getBearerToken() {
    // Try $_SERVER first (works better on XAMPP/Windows)
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
    if ($auth) {
        if (preg_match('/Bearer\s+(\S+)/i', $auth, $matches)) {
            return $matches[1];
        }
    }
    
    // Fallback to apache_request_headers if available
    if (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (isset($headers['Authorization'])) {
            if (preg_match('/Bearer\s+(\S+)/i', $headers['Authorization'], $matches)) {
                return $matches[1];
            }
        }
        // Also check with lowercase key (some servers)
        if (isset($headers['authorization'])) {
            if (preg_match('/Bearer\s+(\S+)/i', $headers['authorization'], $matches)) {
                return $matches[1];
            }
        }
    }
    
    return null;
}

function require_auth() {
    header("Content-Type: application/json; charset=UTF-8");
    
    $token = getBearerToken();
    if (!$token) {
        http_response_code(401);
        echo json_encode(['error'=>'Missing token']);
        exit;
    }
    
    $decoded = JWTAuth::verify($token);
    if (!$decoded) {
        http_response_code(401);
        echo json_encode(['error'=>'Invalid or expired token']);
        exit;
    }
    
    return $decoded;
}
