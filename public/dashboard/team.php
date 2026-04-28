<?php
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/DB.php';
Auth::requireRole('lead');

$pdo = DB::getInstance();
$targetUserId = (int)($_GET['user_id'] ?? 0);

$stmt = $pdo->prepare("SELECT name FROM users WHERE id = ? AND role = 'exec'");
$stmt->execute([$targetUserId]);
$targetUser = $stmt->fetch();

if (!$targetUser) {
    die("Executive not found.");
}

// Fetch links for this exec
$stmt = $pdo->prepare("
    SELECT l.*, 
           COUNT(c.id) as click_count, 
           MAX(c.clicked_at) as last_clicked 
    FROM links l 
    LEFT JOIN clicks c ON l.id = c.link_id 
    WHERE l.user_id = ? 
    GROUP BY l.id 
    ORDER BY l.created_at DESC
");
$stmt->execute([$targetUserId]);
$links = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exec Drilldown - FireCRM</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/public/assets/style.css">
</head>
<body>
    <div class="layout">
        <nav class="sidebar">
            <h2>FireCRM Lead</h2>
            <ul>
                <li><a href="index.php">Team Overview</a></li>
                <li><a href="geo.php">Geo Insights</a></li>
                <li><a href="timeline.php">Timeline</a></li>
                <li><a href="<?= APP_URL ?>/public/panel/index.php">My Panel</a></li>
                <li><a href="<?= APP_URL ?>/public/auth/logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="content">
            <header>
                <h1>Drilldown: <?= htmlspecialchars($targetUser['name']) ?></h1>
                <a href="index.php" class="btn-small secondary">&larr; Back to Team</a>
            </header>

            <h2>Executive Links</h2>
            <div class="table-container">
                <table class="sortable">
                    <thead>
                        <tr>
                            <th>Label</th>
                            <th>Short URL</th>
                            <th>Total Clicks</th>
                            <th>Last Clicked</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($links as $link): ?>
                        <tr>
                            <td><?= htmlspecialchars($link['label']) ?></td>
                            <td><?= APP_URL ?>/go/<?= htmlspecialchars($link['slug']) ?></td>
                            <td><?= $link['click_count'] ?></td>
                            <td><?= $link['last_clicked'] ?: 'Never' ?></td>
                            <td>
                                <?= $link['is_active'] ? '<span class="badge success">Active</span>' : '<span class="badge error">Inactive</span>' ?>
                            </td>
                            <td>
                                <a href="<?= APP_URL ?>/public/panel/activity.php?link_id=<?= $link['id'] ?>" class="btn-small">View Journey</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($links)): ?>
                        <tr><td colspan="6">No links found for this executive.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    <script src="<?= APP_URL ?>/public/assets/app.js"></script>
</body>
</html>
