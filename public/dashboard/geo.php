<?php
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/DB.php';
Auth::requireRole('lead');

$pdo = DB::getInstance();

$filterUserId = (int)($_GET['exec_id'] ?? 0);
$dateRange = $_GET['range'] ?? '30';

// Get execs for dropdown
$execs = $pdo->query("SELECT id, name FROM users WHERE role = 'exec'")->fetchAll();

$query = "
    SELECT city, region, COUNT(c.id) as count 
    FROM clicks c
    JOIN links l ON c.link_id = l.id
    WHERE c.city IS NOT NULL AND c.city != '' 
";
$params = [];

if ($filterUserId) {
    $query .= " AND l.user_id = ?";
    $params[] = $filterUserId;
}

if ($dateRange === 'today') {
    $query .= " AND DATE(c.clicked_at) = CURDATE()";
} elseif ($dateRange === '7') {
    $query .= " AND c.clicked_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} else {
    $query .= " AND c.clicked_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
}

$query .= " GROUP BY city, region ORDER BY count DESC LIMIT 15";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$geoData = $stmt->fetchAll();

$totalClicks = 0;
foreach ($geoData as $row) {
    $totalClicks += $row['count'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Geo Insights - FireCRM</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/public/assets/style.css">
    <style>
        .css-bar-container {
            width: 100%;
            background: #2a2a3c;
            height: 12px;
            border-radius: 6px;
            overflow: hidden;
            margin-top: 5px;
        }
        .css-bar-fill {
            height: 100%;
            background: #e94560;
        }
        .filter-bar {
            margin-bottom: 1rem;
            padding: 1rem;
            background: #1a1a2e;
            border-radius: 8px;
            display: flex;
            gap: 15px;
            align-items: center;
        }
    </style>
</head>
<body>
    <div class="layout">
        <nav class="sidebar">
            <h2>FireCRM Lead</h2>
            <ul>
                <li><a href="index.php">Team Overview</a></li>
                <li><a href="geo.php" class="active">Geo Insights</a></li>
                <li><a href="timeline.php">Timeline</a></li>
                <li><a href="<?= APP_URL ?>/public/panel/index.php">My Panel</a></li>
                <li><a href="<?= APP_URL ?>/public/auth/logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="content">
            <header>
                <h1>Geographic Insights</h1>
            </header>

            <div class="filter-bar">
                <form method="GET" action="" style="display:flex; gap:15px; width:100%;">
                    <div>
                        <label>Date Range:</label>
                        <select name="range" onchange="this.form.submit()" style="padding:0.5rem; border-radius:4px; background:#2a2a3c; color:white; border:1px solid #444;">
                            <option value="today" <?= $dateRange === 'today' ? 'selected' : '' ?>>Today</option>
                            <option value="7" <?= $dateRange === '7' ? 'selected' : '' ?>>Last 7 Days</option>
                            <option value="30" <?= $dateRange === '30' ? 'selected' : '' ?>>Last 30 Days</option>
                        </select>
                    </div>
                    <div>
                        <label>Executive:</label>
                        <select name="exec_id" onchange="this.form.submit()" style="padding:0.5rem; border-radius:4px; background:#2a2a3c; color:white; border:1px solid #444;">
                            <option value="">-- All --</option>
                            <?php foreach ($execs as $ex): ?>
                                <option value="<?= $ex['id'] ?>" <?= $ex['id'] == $filterUserId ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($ex['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>

            <div class="card">
                <h2>Top Regions</h2>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 30%;">City & Region</th>
                                <th style="width: 15%;">Clicks</th>
                                <th style="width: 15%;">% of Total</th>
                                <th style="width: 40%;">Distribution</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($geoData as $row): ?>
                            <?php 
                                $pct = $totalClicks > 0 ? round(($row['count'] / $totalClicks) * 100, 1) : 0; 
                            ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($row['city']) ?></strong><br>
                                    <span style="font-size:0.8em; color:#aaa;"><?= htmlspecialchars($row['region']) ?></span>
                                </td>
                                <td><?= $row['count'] ?></td>
                                <td><?= $pct ?>%</td>
                                <td>
                                    <div class="css-bar-container">
                                        <div class="css-bar-fill" style="width: <?= $pct ?>%;"></div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($geoData)): ?>
                            <tr><td colspan="4" style="text-align:center;">No geo data available for this selection.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    <script src="<?= APP_URL ?>/public/assets/app.js"></script>
</body>
</html>
