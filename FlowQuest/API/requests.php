<?php
// api/requests.php
require 'config.php';
require 'middleware.php';

$method = $_SERVER['REQUEST_METHOD'];
// require auth for all
$user = require_auth(); // returns decoded token array

switch($method) {
    case 'POST':
        // create a request
        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid JSON: ' . json_last_error_msg()]);
            exit;
        }
        $type = $data['type'] ?? 'other';
        $title = $data['title'] ?? '';
        $desc = $data['description'] ?? '';
        if (!$title) { http_response_code(400); echo json_encode(['error'=>'Title required']); exit; }
        $stmt = $pdo->prepare("INSERT INTO requests (user_id, type, title, description) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user['sub'], $type, $title, $desc]);
        echo json_encode(['message'=>'Request created', 'request_id'=>$pdo->lastInsertId()]);
        break;
    case 'GET':
        // list requests. Students: their own. Staff/admin: all
        // Include appointment details if request has been scheduled
        $role = $user['role'] ?? 'student';
        if ($role === 'student') {
            $stmt = $pdo->prepare("SELECT r.*, u.name as student_name, 
                a.id as appointment_id, a.start as appointment_start, a.end as appointment_end, 
                a.location as appointment_location, a.status as appointment_status
                FROM requests r 
                JOIN users u ON r.user_id=u.id 
                LEFT JOIN appointments a ON r.appointment_id = a.id
                WHERE r.user_id=? 
                ORDER BY created_at DESC");
            $stmt->execute([$user['sub']]);
        } else {
            $stmt = $pdo->query("SELECT r.*, u.name as student_name,
                a.id as appointment_id, a.start as appointment_start, a.end as appointment_end,
                a.location as appointment_location, a.status as appointment_status
                FROM requests r 
                JOIN users u ON r.user_id=u.id 
                LEFT JOIN appointments a ON r.appointment_id = a.id
                ORDER BY created_at DESC");
        }
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($rows);
        break;
    case 'PUT':
        // update request: expects id and fields
        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid JSON: ' . json_last_error_msg()]);
            exit;
        }
        $id = $data['id'] ?? null;
        if (!$id) { http_response_code(400); echo json_encode(['error'=>'id required']); exit; }
        // allow admin/staff to change status/assign
        $role = $user['role'] ?? 'student';
        if ($role === 'student') {
            // students may only cancel or update description/title if still pending
            $stmt = $pdo->prepare("SELECT status FROM requests WHERE id=? AND user_id=?");
            $stmt->execute([$id, $user['sub']]);
            $r = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$r) { http_response_code(403); echo json_encode(['error'=>'Not allowed']); exit; }
            if ($r['status'] !== 'pending') { http_response_code(400); echo json_encode(['error'=>'Cannot modify non-pending']); exit; }
            $title = $data['title'] ?? null;
            $desc = $data['description'] ?? null;
            if ($title) $pdo->prepare("UPDATE requests SET title=?, description=?, updated_at=NOW() WHERE id=?")->execute([$title, $desc, $id]);
            echo json_encode(['message'=>'Updated']);
        } else {
            // admin/staff
            $status = $data['status'] ?? null;
            $assigned_to = $data['assigned_to'] ?? null;
            if ($status) {
                $pdo->prepare("UPDATE requests SET status=?, updated_at=NOW() WHERE id=?")->execute([$status, $id]);
            }
            if ($assigned_to) {
                $pdo->prepare("UPDATE requests SET assigned_to=?, updated_at=NOW() WHERE id=?")->execute([$assigned_to, $id]);
            }
            echo json_encode(['message'=>'Updated by staff']);
        }
        break;
    case 'DELETE':
        // delete request: students can delete own, admin/staff can delete any
        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid JSON: ' . json_last_error_msg()]);
            exit;
        }
        $id = $data['id'] ?? null;
        if (!$id) { http_response_code(400); echo json_encode(['error'=>'id required']); exit; }
        $role = $user['role'] ?? 'student';
        if ($role === 'student') {
            // Students can only delete their own requests
            $stmt = $pdo->prepare("DELETE FROM requests WHERE id=? AND user_id=?");
            $stmt->execute([$id, $user['sub']]);
        } else {
            // Admin/staff can delete any request
            $stmt = $pdo->prepare("DELETE FROM requests WHERE id=?");
            $stmt->execute([$id]);
        }
        echo json_encode(['message'=>'Deleted']);
        break;
    default:
        http_response_code(405);
        echo json_encode(['error'=>'Method not allowed']);
}

