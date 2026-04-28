<?php
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/DB.php';
Auth::requireRole('lead');

$pdo = DB::getInstance();

$filterUserId = (int)($_GET['exec_id'] ?? 0);

// Get execs for dropdown
$execs = $pdo->query("SELECT id, name FROM users WHERE role = 'exec'")->fetchAll();

$query = "
    SELECT DATE(c.clicked_at) as date, COUNT(c.id) as count 
    FROM clicks c
    JOIN links l ON c.link_id = l.id
    WHERE c.clicked_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
";
$params = [];

if ($filterUserId) {
    $query .= " AND l.user_id = ?";
    $params[] = $filterUserId;
}

$query .= " GROUP BY DATE(c.clicked_at) ORDER BY date ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$timelineData = $stmt->fetchAll();

// Fill missing days with 0
$chartData = [];
for ($i = 29; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chartData[$date] = 0;
}
foreach ($timelineData as $row) {
    $chartData[$row['date']] = (int)$row['count'];
}

$chartLabels = json_encode(array_keys($chartData));
$chartValues = json_encode(array_values($chartData));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Timeline - FireCRM</title>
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
        .filter-bar {
            margin-bottom: 1rem;
            padding: 1rem;
            background: #fff;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="layout">
        <nav class="sidebar">
            <h2>FireCRM Lead</h2>
            <ul>
                <li><a href="index.php">Team Overview</a></li>
                <li><a href="geo.php">Geo Insights</a></li>
                <li><a href="timeline.php" class="active">Timeline</a></li>
                <li><a href="<?= APP_URL ?>/public/panel/index.php">My Panel</a></li>
                <li><a href="<?= APP_URL ?>/public/auth/logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="content">
            <header>
                <h1>Clicks Over Time (Last 30 Days)</h1>
            </header>

            <div class="filter-bar">
                <form method="GET" action="">
                    <label>Filter by Executive:</label>
                    <select name="exec_id" onchange="this.form.submit()" style="padding:0.5rem; margin-left:1rem; border-radius:4px; border:1px solid #ccc;">
                        <option value="">-- All Executives --</option>
                        <?php foreach ($execs as $ex): ?>
                            <option value="<?= $ex['id'] ?>" <?= $ex['id'] == $filterUserId ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ex['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <div class="chart-container">
                <canvas id="timelineChart"></canvas>
            </div>
        </main>
    </div>

    <script>
    // Vanilla JS Line Chart implementation
    const labels = <?= $chartLabels ?>;
    const values = <?= $chartValues ?>;
    
    const canvas = document.getElementById('timelineChart');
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
        const xStep = (width - padding * 2) / (labels.length - 1);
        
        // Draw grid
        ctx.beginPath();
        ctx.strokeStyle = '#f0f0f0';
        for(let i=0; i<=5; i++) {
            const y = padding + i * ((height - padding * 2) / 5);
            ctx.moveTo(padding, y);
            ctx.lineTo(width - padding, y);
        }
        ctx.stroke();
        
        // Draw line
        ctx.beginPath();
        ctx.strokeStyle = '#e94560';
        ctx.lineWidth = 3;
        ctx.lineJoin = 'round';
        
        values.forEach((val, i) => {
            const x = padding + i * xStep;
            const y = height - padding - ((val / maxValue) * (height - padding * 2));
            if (i === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
        });
        ctx.stroke();
        
        // Draw points
        ctx.fillStyle = '#1a1a2e';
        values.forEach((val, i) => {
            const x = padding + i * xStep;
            const y = height - padding - ((val / maxValue) * (height - padding * 2));
            ctx.beginPath();
            ctx.arc(x, y, 4, 0, Math.PI * 2);
            ctx.fill();
            
            // X-axis label (only every 5 days for readability)
            if (i % 5 === 0 || i === labels.length - 1) {
                ctx.font = '10px sans-serif';
                ctx.textAlign = 'center';
                const dateParts = labels[i].split('-');
                ctx.fillText(dateParts[1]+'/'+dateParts[2], x, height - padding + 15);
            }
        });
    }
    </script>
    <script src="<?= APP_URL ?>/public/assets/app.js"></script>
</body>
</html>
