<?php
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/DB.php';
Auth::requireRole('lead');

$pdo = DB::getInstance();

$stmt = $pdo->query("
    SELECT city, COUNT(id) as count 
    FROM clicks 
    WHERE city IS NOT NULL AND city != '' 
    GROUP BY city 
    ORDER BY count DESC 
    LIMIT 10
");
$geoData = $stmt->fetchAll();

$chartLabels = json_encode(array_column($geoData, 'city'));
$chartValues = json_encode(array_column($geoData, 'count'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Geo Insights - FireCRM</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/public/assets/style.css">
    <style>
        .chart-container {
            width: 100%;
            height: 400px;
            margin-bottom: 2rem;
            position: relative;
        }
        canvas {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            width: 100%;
            height: 100%;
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

            <div class="chart-container">
                <canvas id="geoChart"></canvas>
            </div>

            <h2>Top Cities</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>City</th>
                            <th>Clicks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($geoData as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['city']) ?></td>
                            <td><?= $row['count'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($geoData)): ?>
                        <tr><td colspan="2">No geo data available yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    
    <script>
    // Vanilla JS Bar Chart implementation
    const labels = <?= $chartLabels ?>;
    const values = <?= $chartValues ?>;
    
    const canvas = document.getElementById('geoChart');
    if (canvas && labels.length > 0) {
        const ctx = canvas.getContext('2d');
        const padding = 40;
        const width = canvas.offsetWidth;
        const height = canvas.offsetHeight;
        
        // Handle high DPI
        canvas.width = width * window.devicePixelRatio;
        canvas.height = height * window.devicePixelRatio;
        ctx.scale(window.devicePixelRatio, window.devicePixelRatio);
        
        const maxValue = Math.max(...values, 10);
        const barWidth = (width - padding * 2) / labels.length - 10;
        
        ctx.fillStyle = '#1a1a2e';
        ctx.font = '12px Inter, sans-serif';
        
        // Draw bars
        values.forEach((val, i) => {
            const barHeight = (val / maxValue) * (height - padding * 2);
            const x = padding + i * (barWidth + 10);
            const y = height - padding - barHeight;
            
            // Bar
            ctx.fillStyle = '#e94560';
            ctx.fillRect(x, y, barWidth, barHeight);
            
            // Label
            ctx.fillStyle = '#1a1a2e';
            ctx.textAlign = 'center';
            ctx.fillText(labels[i].substring(0, 10), x + barWidth/2, height - padding + 15);
            ctx.fillText(val, x + barWidth/2, y - 5);
        });
        
        // Axis line
        ctx.beginPath();
        ctx.moveTo(padding, height - padding);
        ctx.lineTo(width - padding, height - padding);
        ctx.strokeStyle = '#ccc';
        ctx.stroke();
    }
    </script>
    <script src="<?= APP_URL ?>/public/assets/app.js"></script>
</body>
</html>
