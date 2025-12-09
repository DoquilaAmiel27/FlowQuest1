<?php
// api/appointments.php
require 'config.php';
require 'middleware.php';

$method = $_SERVER['REQUEST_METHOD'];
$user = require_auth();
$role = $user['role'] ?? 'student';

switch($method) {
    case 'POST':
        // create appointment (staff/admin schedule or student request an appointment)
        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid JSON: ' . json_last_error_msg(), 'received' => substr($rawInput, 0, 100)]);
            exit;
        }
        $start = $data['start'] ?? null;
        $end = $data['end'] ?? null;
        $request_id = $data['request_id'] ?? null;
        $location = $data['location'] ?? 'BSIT Office';

        if (!$start || !$end) { http_response_code(400); echo json_encode(['error'=>'start/end required']); exit; }

        // check availability: ensure no overlapping appointment for the staff assigned or any appointment conflict
        $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM appointments WHERE NOT (end <= ? OR start >= ?) AND status='scheduled'");
        $stmt->execute([$start, $end]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($r['cnt'] > 0) {
            http_response_code(409); echo json_encode(['error'=>'Time slot conflict']); exit;
        }

        $stmt = $pdo->prepare("INSERT INTO appointments (request_id, start, end, location, created_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$request_id, $start, $end, $location, $user['sub']]);
        $aid = $pdo->lastInsertId();

        // link appointment to request if provided
        if ($request_id) {
            $pdo->prepare("UPDATE requests SET appointment_id=?, status='in_progress' WHERE id=?")->execute([$aid, $request_id]);
        }
        echo json_encode(['message'=>'Appointment scheduled', 'appointment_id'=>$aid]);
        break;

    case 'GET':
        // return appointments; optional filter ?from=...&to=...
        $from = $_GET['from'] ?? null;
        $to = $_GET['to'] ?? null;

        if ($role === 'student') {
            $stmt = $pdo->prepare("SELECT a.*, r.title, u.name as created_by_name
                FROM appointments a 
                LEFT JOIN requests r ON a.request_id=r.id
                LEFT JOIN users u ON a.created_by=u.id
                WHERE (r.user_id = ? OR a.created_by = ?)
                " . ($from && $to ? " AND a.start BETWEEN ? AND ?" : "") . " ORDER BY a.start ASC");
            if ($from && $to) {
                $stmt->execute([$user['sub'], $user['sub'], $from, $to]);
            } else {
                $stmt->execute([$user['sub'], $user['sub']]);
            }
        } else {
            $q = "SELECT a.*, r.title, r.user_id as request_user_id, u.name as created_by_name, 
                  (SELECT name FROM users WHERE id = r.user_id) as student_name 
                  FROM appointments a 
                  LEFT JOIN requests r ON a.request_id=r.id 
                  LEFT JOIN users u ON a.created_by=u.id ";
            if ($from && $to) {
                $q .= " WHERE a.start BETWEEN ? AND ? ";
                $stmt = $pdo->prepare($q . " ORDER BY a.start ASC");
                $stmt->execute([$from, $to]);
            } else {
                $stmt = $pdo->query($q . " ORDER BY a.start ASC");
            }
        }
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($rows);
        break;

    case 'PUT':
        // update appointment (reschedule or status)
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $data['id'] ?? null;
        if (!$id) { http_response_code(400); echo json_encode(['error'=>'id required']); exit; }
        $start = $data['start'] ?? null;
        $end = $data['end'] ?? null;
        $status = $data['status'] ?? null;

        if ($start && $end) {
            // check conflict
            $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM appointments WHERE id != ? AND NOT (end <= ? OR start >= ?) AND status='scheduled'");
            $stmt->execute([$id, $start, $end]);
            $r = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($r['cnt'] > 0) { http_response_code(409); echo json_encode(['error'=>'Time conflict']); exit; }
            $pdo->prepare("UPDATE appointments SET start=?, end=?, updated_at=NOW() WHERE id=?")->execute([$start, $end, $id]);
        }
        if ($status) {
            $pdo->prepare("UPDATE appointments SET status=? WHERE id=?")->execute([$status, $id]);
        }
        echo json_encode(['message'=>'Updated']);
        break;

    case 'DELETE':
        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid JSON: ' . json_last_error_msg()]);
            exit;
        }
        $id = $data['id'] ?? null;
        if (!$id) { http_response_code(400); echo json_encode(['error'=>'id required']); exit; }
        $pdo->prepare("DELETE FROM appointments WHERE id=?")->execute([$id]);
        echo json_encode(['message'=>'Deleted']);
        break;

    default:
        http_response_code(405);
        echo json_encode(['error'=>'Method not allowed']);
}
