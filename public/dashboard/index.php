<?php
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/DB.php';
Auth::requireRole('lead');

$user = Auth::getCurrentUser();
$pdo = DB::getInstance();

// Stats
$todayClicks = $pdo->query("SELECT COUNT(*) FROM clicks WHERE DATE(clicked_at) = CURDATE()")->fetchColumn();
$uniqueVisitors = $pdo->query("SELECT COUNT(DISTINCT visitor_id) FROM clicks WHERE visitor_id IS NOT NULL AND visitor_id != ''")->fetchColumn();

// Best Exec
$bestExecStmt = $pdo->query("
    SELECT u.name, COUNT(c.id) as count 
    FROM users u
    JOIN links l ON u.id = l.user_id
    JOIN clicks c ON l.id = c.link_id
    WHERE u.role = 'exec'
    GROUP BY u.id
    ORDER BY count DESC LIMIT 1
");
$bestExec = $bestExecStmt->fetch();

// Avg pages per visitor
$totalPageviews = $pdo->query("SELECT COUNT(*) FROM pageviews")->fetchColumn();
$pvUniqueVisitors = $pdo->query("SELECT COUNT(DISTINCT visitor_id) FROM pageviews")->fetchColumn();
$avgPages = $pvUniqueVisitors > 0 ? round($totalPageviews / $pvUniqueVisitors, 1) : 0;

// Execs Table
$execsStmt = $pdo->query("
    SELECT 
        u.id, 
        u.name,
        COUNT(DISTINCT l.id) as total_links,
        COUNT(DISTINCT c.id) as clicks_this_week,
        COUNT(DISTINCT c.visitor_id) as unique_visitors,
        SUM(CASE WHEN c.is_return = 1 THEN 1 ELSE 0 END) as return_clicks
    FROM users u
    LEFT JOIN links l ON u.id = l.user_id
    LEFT JOIN clicks c ON l.id = c.link_id AND c.clicked_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    WHERE u.role = 'exec'
    GROUP BY u.id
");
$execs = $execsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lead Dashboard - FireCRM</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/public/assets/style.css">
</head>
<body>
    <div class="layout">
        <nav class="sidebar">
            <h2>FireCRM Lead</h2>
            <ul>
                <li><a href="index.php" class="active">Team Overview</a></li>
                <li><a href="geo.php">Geo Insights</a></li>
                <li><a href="timeline.php">Timeline</a></li>
                <li><a href="<?= APP_URL ?>/public/panel/index.php">My Panel</a></li>
                <li><a href="<?= APP_URL ?>/public/auth/logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="content">
            <header>
                <h1>Team Performance</h1>
            </header>
            
            <div class="cards">
                <div class="card">
                    <h3>Team Clicks Today</h3>
                    <div class="value"><?= $todayClicks ?></div>
                </div>
                <div class="card">
                    <h3>Total Unique Visitors</h3>
                    <div class="value"><?= $uniqueVisitors ?></div>
                </div>
                <div class="card">
                    <h3>Best Exec</h3>
                    <div class="value" style="font-size:1.5rem;"><?= htmlspecialchars($bestExec['name'] ?? 'N/A') ?></div>
                </div>
                <div class="card">
                    <h3>Avg Pages/Visitor</h3>
                    <div class="value"><?= $avgPages ?></div>
                </div>
            </div>

            <!-- Live Feed Panel -->
            <div class="card" style="margin-bottom: 2rem;">
                <h2 style="display:flex; justify-content:space-between; align-items:center;">
                    Live Activity Feed <span id="live_status" style="font-size:0.5em; color:#25D366;">● Live</span>
                </h2>
                <div class="table-container" style="max-height: 300px; overflow-y: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Exec</th>
                                <th>Link</th>
                                <th>Location</th>
                                <th>Device</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody id="live_feed_body">
                            <tr><td colspan="5" style="text-align:center;">Loading live feed...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <h2>Executives Performance (Last 7 Days)</h2>
            <div class="table-container">
                <table class="sortable">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Links Created</th>
                            <th>Clicks This Week</th>
                            <th>Unique Visitors</th>
                            <th>Return Rate %</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($execs as $exec): ?>
                        <?php 
                            $returnRate = $exec['clicks_this_week'] > 0 
                                ? round(($exec['return_clicks'] / $exec['clicks_this_week']) * 100, 1) 
                                : 0; 
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($exec['name']) ?></td>
                            <td><?= $exec['total_links'] ?></td>
                            <td><?= $exec['clicks_this_week'] ?></td>
                            <td><?= $exec['unique_visitors'] ?></td>
                            <td><?= $returnRate ?>%</td>
                            <td>
                                <a href="team.php?user_id=<?= $exec['id'] ?>" class="btn-small">Drilldown</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
        function loadLiveFeed() {
            fetch('<?= APP_URL ?>/public/api/live_feed.php')
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.feed) {
                        const tbody = document.getElementById('live_feed_body');
                        tbody.innerHTML = '';
                        data.feed.forEach((item, index) => {
                            const tr = document.createElement('tr');
                            if (index === 0) tr.classList.add('pulse'); // Highlight newest row
                            
                            const deviceIcon = item.device_type.toLowerCase().includes('mobile') ? '📱' : '💻';
                            
                            tr.innerHTML = `
                                <td>${item.exec_name}</td>
                                <td>${item.link_label}</td>
                                <td>${item.city}</td>
                                <td>${deviceIcon} ${item.browser}</td>
                                <td>${item.time_ago}</td>
                            `;
                            tbody.appendChild(tr);
                        });
                    }
                })
                .catch(err => console.error('Live feed error:', err));
        }

        // Initial load
        loadLiveFeed();
        // Refresh every 30 seconds
        setInterval(loadLiveFeed, 30000);
    </script>
    <script src="<?= APP_URL ?>/public/assets/app.js"></script>
</body>
</html>
