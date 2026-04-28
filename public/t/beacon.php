<?php
/**
 * Receives all JS pings (fingerprint + pageview + heartbeat)
 */

require_once __DIR__ . '/../../src/DB.php';
require_once __DIR__ . '/../../config.php';

// Handle CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Ensure JSON
$contentType = $_SERVER["CONTENT_TYPE"] ?? '';
if (strpos($contentType, "application/json") === false && strpos($contentType, "text/plain") === false) {
    http_response_code(400);
    exit("Invalid content type");
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['action'])) {
    http_response_code(400);
    exit("Invalid payload");
}

$pdo = DB::getInstance();

if ($data['action'] === 'fingerprint') {
    // Update click row with JS-provided fingerprint
    $tid = $data['tid'] ?? '';
    $screen = substr($data['screen'] ?? '', 0, 20);
    $timezone = substr($data['timezone'] ?? '', 0, 60);
    $vid = substr($data['visitor_id'] ?? '', 0, 64);

    if ($tid) {
        $stmt = $pdo->prepare("UPDATE clicks SET screen_res = ?, timezone = ?, visitor_id = ? WHERE tid = ?");
        $stmt->execute([$screen, $timezone, $vid, $tid]);
    }
} 
elseif ($data['action'] === 'pageview') {
    // Initial pageview from pixel.js
    $tid = $data['tid'] ?? null;
    $vid = $data['visitor_id'] ?? null;
    $url = substr($data['url'] ?? '', 0, 500);
    $title = substr($data['title'] ?? '', 0, 300);
    $referrer = substr($data['referrer'] ?? '', 0, 500);

    $stmt = $pdo->prepare("INSERT INTO pageviews (tid, visitor_id, page_url, page_title, referrer) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$tid, $vid, $url, $title, $referrer]);
    
    // Return the inserted ID so pixel can use it for heartbeat
    echo json_encode(['pvid' => $pdo->lastInsertId()]);
}
elseif ($data['action'] === 'heartbeat') {
    // Heartbeat updates time spent and scroll depth
    $pvid = $data['pvid'] ?? null;
    $timeSpent = (int)($data['time_spent'] ?? 0);
    $scroll = (int)($data['scroll_depth'] ?? 0);

    if ($pvid) {
        $stmt = $pdo->prepare("UPDATE pageviews SET time_spent_seconds = ?, scroll_depth_pct = ? WHERE id = ?");
        $stmt->execute([$timeSpent, $scroll, $pvid]);
    }
}

http_response_code(200);
exit;
