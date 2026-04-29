<?php
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/DB.php';
Auth::requireRole('admin');

$pdo = DB::getInstance();

$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalLinks = $pdo->query("SELECT COUNT(*) FROM links")->fetchColumn();
$totalDomains = $pdo->query("SELECT COUNT(*) FROM client_domains")->fetchColumn();
$totalClicks = $pdo->query("SELECT COUNT(*) FROM clicks")->fetchColumn();

// Recent domains
$recentDomains = $pdo->query("
    SELECT cd.*, u.name as creator 
    FROM client_domains cd 
    LEFT JOIN users u ON cd.created_by = u.id 
    ORDER BY cd.created_at DESC LIMIT 5
")->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - FireCRM</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/public/assets/style.css">
</head>
<body>
    <div class="layout">
        <nav class="sidebar">
            <h2>FireCRM Admin</h2>
            <ul>
                <li><a href="index.php" class="active">Overview</a></li>
                <li><a href="users.php">Manage Users</a></li>
                <li><a href="domains.php">Client Domains</a></li>
                <li><a href="integration.php">Integrations</a></li>
                <li><a href="<?= APP_URL ?>/public/auth/logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="content">
            <header>
                <h1>Admin Dashboard</h1>
            </header>
            
            <div class="cards">
                <div class="card">
                    <h3>Total Users</h3>
                    <div class="value"><?= $totalUsers ?></div>
                </div>
                <div class="card">
                    <h3>Active Client Domains</h3>
                    <div class="value"><?= $totalDomains ?></div>
                </div>
                <div class="card">
                    <h3>Total Links Created</h3>
                    <div class="value"><?= $totalLinks ?></div>
                </div>
                <div class="card">
                    <h3>Total Global Clicks</h3>
                    <div class="value"><?= $totalClicks ?></div>
                </div>
            </div>

            <h2>Recently Added Client Domains</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Domain</th>
                            <th>Added By</th>
                            <th>Added On</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentDomains as $d): ?>
                        <tr>
                            <td><?= htmlspecialchars($d['domain']) ?></td>
                            <td><?= htmlspecialchars($d['creator'] ?: 'System') ?></td>
                            <td><?= $d['created_at'] ?></td>
                            <td>
                                <?= $d['is_active'] ? '<span class="badge success">Active</span>' : '<span class="badge error">Inactive</span>' ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recentDomains)): ?>
                        <tr><td colspan="4">No client domains added yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
