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
$filterUserId = isset($_GET['user_id']) && $_GET['user_id'] !== 'all' ? (int)$_GET['user_id'] : 0;
$range = (int)($_GET['range'] ?? 30);

try {
    $query = "
        SELECT 
            DATE(c.clicked_at) as date, 
            COUNT(c.id) as total_clicks,
            COUNT(DISTINCT c.visitor_id) as unique_visitors
        FROM clicks c
        JOIN links l ON c.link_id = l.id
        WHERE c.clicked_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
    ";
    $params = [$range];

    if ($filterUserId > 0) {
        $query .= " AND l.user_id = ?";
        $params[] = $filterUserId;
    }

    $query .= " GROUP BY DATE(c.clicked_at) ORDER BY date ASC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $timelineData = $stmt->fetchAll();

    // Fill missing days
    $chartData = [];
    for ($i = $range - 1; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $chartData[$date] = ['clicks' => 0, 'uniques' => 0];
    }
    
    foreach ($timelineData as $row) {
        $date = $row['date'];
        if (isset($chartData[$date])) {
            $chartData[$date] = [
                'clicks' => (int)$row['total_clicks'],
                'uniques' => (int)$row['unique_visitors']
            ];
        }
    }

    echo json_encode([
        "success" => true,
        "labels" => array_keys($chartData),
        "clicks" => array_column(array_values($chartData), 'clicks'),
        "uniques" => array_column(array_values($chartData), 'uniques')
    ]);

} catch (Exception $e) {
    echo json_encode(["success" => false, "error" => "Database error"]);
}
