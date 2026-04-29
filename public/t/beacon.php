<?php
/**
 * Receives all JS pings (fingerprint + pageview + heartbeat + final)
 */

require_once __DIR__ . '/../../src/DB.php';
require_once __DIR__ . '/../../config.php';

// 1. Only accepts POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'OPTIONS') {
    http_response_code(405);
    echo json_encode(["success" => false, "error" => "Method Not Allowed"]);
    exit;
}

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$isAllowedOrigin = false;

if ($origin !== '') {
    try {
        $pdo = DB::getInstance();
        $stmt = $pdo->prepare("SELECT domain FROM client_domains WHERE is_active = 1");
        $stmt->execute();
        $allowedDomains = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($allowedDomains as $allowed) {
            if ($origin === $allowed || rtrim($origin, '/') === rtrim($allowed, '/')) {
                $isAllowedOrigin = true;
                break;
            }
        }
    } catch (Exception $e) {
        // Fallback or ignore
    }
}

// Handle CORS
if ($isAllowedOrigin) {
    header("Access-Control-Allow-Origin: " . $origin);
} else {
    // If no origin is provided (e.g., direct CURL) or it doesn't match, we might block or allow depending on strictness.
    // Given the prompt: "Validates the Origin header against a whitelist... returns 403 on bad origin"
    if ($origin !== '') {
        http_response_code(403);
        echo json_encode(["success" => false, "error" => "Forbidden Origin"]);
        exit;
    }
}

header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// 2. Only accepts Content-Type: application/json
$contentType = $_SERVER["CONTENT_TYPE"] ?? '';
if (strpos($contentType, "application/json") === false) {
    http_response_code(415);
    echo json_encode(["success" => false, "error" => "Unsupported Media Type"]);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['action'])) {
    http_response_code(400);
    echo json_encode(["success" => false, "error" => "Invalid payload"]);
    exit;
}

// Helper to sanitize inputs
function sanitizeTid($tid) {
    return preg_match('/^[a-zA-Z0-9_]{1,32}$/', $tid) ? $tid : null;
}
function sanitizeVid($vid) {
    // UUID format check (loose to allow JS fallback UUIDs)
    return preg_match('/^[a-zA-Z0-9_-]{16,64}$/', $vid) ? $vid : null;
}
function sanitizeUrl($url) {
    return filter_var($url, FILTER_SANITIZE_URL);
}

// We already instantiated $pdo for the CORS check, but in case it wasn't instantiated:
if (!isset($pdo)) {
    $pdo = DB::getInstance();
}
$action = $data['action'];
$action = $data['action'];

if ($action === 'fingerprint') {
    $tid = sanitizeTid($data['tid'] ?? '');
    $vid = sanitizeVid($data['visitor_id'] ?? '');
    $screen = substr(strip_tags($data['screen'] ?? ''), 0, 20);
    $timezone = substr(strip_tags($data['timezone'] ?? ''), 0, 60);

    if ($tid) {
        $stmt = $pdo->prepare("UPDATE clicks SET screen_res = ?, timezone = ?, visitor_id = ? WHERE tid = ?");
        $stmt->execute([$screen, $timezone, $vid, $tid]);
        echo json_encode(["success" => true]);
    } else {
        http_response_code(400);
        echo json_encode(["success" => false, "error" => "Invalid tid"]);
    }
} 
elseif ($action === 'pageview') {
    $tid = sanitizeTid($data['tid'] ?? '');
    $vid = sanitizeVid($data['visitor_id'] ?? '');
    $url = sanitizeUrl($data['page_url'] ?? '');
    $title = substr(strip_tags($data['page_title'] ?? ''), 0, 300);
    $referrer = sanitizeUrl($data['referrer'] ?? '');
    $timeSpent = max(0, min(86400, (int)($data['time_spent_seconds'] ?? 0)));
    $scroll = max(0, min(100, (int)($data['scroll_depth_pct'] ?? 0)));

    if ($vid && $url) {
        $stmt = $pdo->prepare("INSERT INTO pageviews (tid, visitor_id, page_url, page_title, time_spent_seconds, scroll_depth_pct, referrer) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$tid, $vid, $url, $title, $timeSpent, $scroll, $referrer]);
        echo json_encode(["success" => true]);
    } else {
        http_response_code(400);
        echo json_encode(["success" => false, "error" => "Invalid vid or url"]);
    }
}
elseif ($action === 'heartbeat' || $action === 'final') {
    $tid = sanitizeTid($data['tid'] ?? '');
    $vid = sanitizeVid($data['visitor_id'] ?? '');
    $timeSpent = max(0, min(86400, (int)($data['time_spent_seconds'] ?? 0)));
    $scroll = max(0, min(100, (int)($data['scroll_depth_pct'] ?? 0)));
    $isFinal = ($action === 'final') ? 1 : 0;

    if ($vid) {
        // Update the most recent pageview for this visitor/tid
        $query = "UPDATE pageviews SET time_spent_seconds = ?, scroll_depth_pct = ?";
        if ($isFinal) {
            $query .= ", is_final = 1";
        }
        $query .= " WHERE visitor_id = ?";
        $params = [$timeSpent, $scroll, $vid];

        if ($tid) {
            $query .= " AND tid = ?";
            $params[] = $tid;
        }

        // We can't easily ORDER BY and LIMIT in a generic UPDATE across all MySQL versions easily with multiple conditions without a subquery if it's strictly the latest. 
        // We'll update the row with the max ID for this visitor.
        $subStmt = $pdo->prepare("SELECT id FROM pageviews WHERE visitor_id = ? ORDER BY pinged_at DESC LIMIT 1");
        $subStmt->execute([$vid]);
        $latest = $subStmt->fetch();

        if ($latest) {
            $updateQuery = "UPDATE pageviews SET time_spent_seconds = ?, scroll_depth_pct = ?";
            if ($isFinal) {
                $updateQuery .= ", is_final = 1";
            }
            $updateQuery .= " WHERE id = ?";
            
            $stmt = $pdo->prepare($updateQuery);
            $stmt->execute([$timeSpent, $scroll, $latest['id']]);
            echo json_encode(["success" => true]);
        } else {
            echo json_encode(["success" => false, "error" => "No pageview found"]);
        }
    } else {
        http_response_code(400);
        echo json_encode(["success" => false, "error" => "Invalid visitor_id"]);
    }
}
else {
    http_response_code(400);
    echo json_encode(["success" => false, "error" => "Unknown action"]);
}
exit;
