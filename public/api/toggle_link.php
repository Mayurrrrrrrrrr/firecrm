<?php
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/DB.php';
require_once __DIR__ . '/../../src/LinkManager.php';

header('Content-Type: application/json');

Auth::initSession();
if (!Auth::isLoggedIn()) {
    echo json_encode(["success" => false, "error" => "Unauthorized"]);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || empty($data['link_id'])) {
    echo json_encode(["success" => false, "error" => "Invalid payload"]);
    exit;
}

try {
    LinkManager::toggleStatus((int)$data['link_id'], $_SESSION['user_id']);
    echo json_encode(["success" => true]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "error" => "Database error"]);
}
