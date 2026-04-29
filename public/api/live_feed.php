<?php
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/DB.php';

header('Content-Type: application/json');

Auth::initSession();
if (!Auth::isLoggedIn() || $_SESSION['user_role'] !== 'lead') {
    echo json_encode(["success" => false, "error" => "Unauthorized"]);
    exit;
}

$pdo = DB::getInstance();

try {
    $stmt = $pdo->query("
        SELECT 
            c.city, 
            c.device_type, 
            c.browser,
            c.clicked_at,
            l.label as link_label,
            u.name as exec_name
        FROM clicks c
        JOIN links l ON c.link_id = l.id
        JOIN users u ON l.created_by = u.id
        ORDER BY c.clicked_at DESC
        LIMIT 20
    ");
    $recent = $stmt->fetchAll();

    $feed = [];
    $now = time();
    foreach ($recent as $row) {
        $timeAgo = $now - strtotime($row['clicked_at']);
        $timeStr = "just now";
        if ($timeAgo > 60) {
            $mins = floor($timeAgo / 60);
            if ($mins > 60) {
                $hours = floor($mins / 60);
                $timeStr = "$hours hr ago";
            } else {
                $timeStr = "$mins min ago";
            }
        }

        $feed[] = [
            'exec_name' => htmlspecialchars($row['exec_name']),
            'link_label' => htmlspecialchars($row['link_label']),
            'city' => htmlspecialchars($row['city'] ?: 'Unknown'),
            'device_type' => htmlspecialchars($row['device_type']),
            'browser' => htmlspecialchars($row['browser']),
            'time_ago' => $timeStr
        ];
    }

    echo json_encode(["success" => true, "feed" => $feed]);

} catch (Exception $e) {
    echo json_encode(["success" => false, "error" => "Database error"]);
}
