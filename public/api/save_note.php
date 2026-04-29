<?php
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/DB.php';

header('Content-Type: application/json');

Auth::initSession();
if (!Auth::isLoggedIn()) {
    echo json_encode(["success" => false, "error" => "Unauthorized"]);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || empty($data['visitor_id']) || empty($data['note'])) {
    echo json_encode(["success" => false, "error" => "Invalid payload"]);
    exit;
}

$pdo = DB::getInstance();

try {
    $stmt = $pdo->prepare("INSERT INTO visitor_notes (visitor_id, link_id, note, created_by) VALUES (?, ?, ?, ?)");
    $stmt->execute([
        $data['visitor_id'],
        !empty($data['link_id']) ? (int)$data['link_id'] : null,
        substr(strip_tags($data['note']), 0, 1000),
        $_SESSION['user_id']
    ]);

    echo json_encode(["success" => true]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "error" => "Database error"]);
}
