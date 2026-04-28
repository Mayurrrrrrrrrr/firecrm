<?php
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/DB.php';
Auth::requireRole(); // 'exec' or 'lead' can access this

$user = Auth::getCurrentUser();
$pdo = DB::getInstance();

// Summary stats
$stmt = $pdo->prepare("SELECT COUNT(id) FROM links WHERE user_id = ?");
$stmt->execute([$user['id']]);
$totalLinks = $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(c.id) 
    FROM clicks c 
    JOIN links l ON c.link_id = l.id 
    WHERE l.user_id = ? AND c.clicked_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
");
$stmt->execute([$user['id']]);
$clicksThisWeek = $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT c.visitor_id) 
    FROM clicks c 
    JOIN links l ON c.link_id = l.id 
    WHERE l.user_id = ? AND c.visitor_id IS NOT NULL AND c.visitor_id != ''
");
$stmt->execute([$user['id']]);
$uniqueVisitors = $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT c.visitor_id) 
    FROM clicks c 
    JOIN links l ON c.link_id = l.id 
    WHERE l.user_id = ? AND c.is_return = 1
");
$stmt->execute([$user['id']]);
$returnVisitors = $stmt->fetchColumn();

// Recent activity
$stmt = $pdo->prepare("
    SELECT c.*, l.label 
    FROM clicks c 
    JOIN links l ON c.link_id = l.id 
    WHERE l.user_id = ? 
    ORDER BY c.clicked_at DESC 
    LIMIT 10
");
$stmt->execute([$user['id']]);
$recentActivity = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - FireCRM</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/public/assets/style.css">
</head>
<body>
    <div class="layout">
        <nav class="sidebar">
            <h2>FireCRM</h2>
            <ul>
                <li><a href="index.php" class="active">Overview</a></li>
                <li><a href="links.php">My Links</a></li>
                <?php if ($user['role'] === 'lead'): ?>
                <li><a href="<?= APP_URL ?>/public/dashboard/index.php">Lead Dashboard</a></li>
                <?php endif; ?>
                <li><a href="<?= APP_URL ?>/public/auth/logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="content">
            <header>
                <h1>Welcome, <?= htmlspecialchars($user['name']) ?></h1>
            </header>
            
            <div class="cards">
                <div class="card">
                    <h3>Total Links</h3>
                    <div class="value"><?= $totalLinks ?></div>
                </div>
                <div class="card">
                    <h3>Clicks (7 Days)</h3>
                    <div class="value"><?= $clicksThisWeek ?></div>
                </div>
                <div class="card">
                    <h3>Unique Visitors</h3>
                    <div class="value"><?= $uniqueVisitors ?></div>
                </div>
                <div class="card">
                    <h3>Return Visitors</h3>
                    <div class="value"><?= $returnVisitors ?></div>
                </div>
            </div>

            <h2>Recent Activity</h2>
            <div class="table-container">
                <table class="sortable">
                    <thead>
                        <tr>
                            <th>Link</th>
                            <th>City</th>
                            <th>Device</th>
                            <th>Time</th>
                            <th>Returning?</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentActivity as $act): ?>
                        <tr>
                            <td><?= htmlspecialchars($act['label']) ?></td>
                            <td><?= htmlspecialchars($act['city'] ?: 'Unknown') ?></td>
                            <td><?= htmlspecialchars($act['device_type'] . ' / ' . $act['browser']) ?></td>
                            <td><?= htmlspecialchars($act['clicked_at']) ?></td>
                            <td>
                                <?php if ($act['is_return']): ?>
                                    <span class="badge success">Yes</span>
                                <?php else: ?>
                                    <span class="badge neutral">No</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recentActivity)): ?>
                        <tr><td colspan="5">No recent activity.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    <script src="<?= APP_URL ?>/public/assets/app.js"></script>
</body>
</html>
