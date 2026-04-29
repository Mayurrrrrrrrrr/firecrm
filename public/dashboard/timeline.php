<?php
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/DB.php';
Auth::requireRole('lead');

$pdo = DB::getInstance();

// Get execs for dropdown
$execs = $pdo->query("SELECT id, name FROM users WHERE role = 'exec'")->fetchAll();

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
                <div>
                    <label>Executive:</label>
                    <select id="execFilter" onchange="loadChart()" style="padding:0.5rem; border-radius:4px; background:#2a2a3c; color:white; border:1px solid #444;">
                        <option value="all">-- All --</option>
                        <?php foreach ($execs as $ex): ?>
                            <option value="<?= $ex['id'] ?>"><?= htmlspecialchars($ex['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="chart-container">
                <canvas id="timelineChart"></canvas>
            </div>
            
            <div style="text-align:center; color:#aaa; font-size:0.9em; margin-top:10px;">
                <span style="display:inline-block; width:12px; height:12px; background:#e94560; border-radius:50%; margin-right:5px;"></span> Total Clicks
                <span style="display:inline-block; width:12px; height:12px; background:#25D366; border-radius:50%; margin-right:5px; margin-left:15px;"></span> Unique Visitors
            </div>
        </main>
    </div>

    <script>
    let currentChartContext = null;

    function loadChart() {
        const execId = document.getElementById('execFilter').value;
        fetch(`<?= APP_URL ?>/public/api/chart_data.php?range=30&user_id=${execId}`)
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    drawChart(data.labels, data.clicks, data.uniques);
                }
            })
            .catch(err => console.error("Error loading chart:", err));
    }

    function drawChart(labels, clicks, uniques) {
        const canvas = document.getElementById('timelineChart');
        if (!canvas) return;
        
        const ctx = canvas.getContext('2d');
        const padding = 40;
        const width = canvas.offsetWidth;
        const height = canvas.offsetHeight;
        
        // Reset scale/clear
        canvas.width = width * window.devicePixelRatio;
        canvas.height = height * window.devicePixelRatio;
        ctx.scale(window.devicePixelRatio, window.devicePixelRatio);
        ctx.clearRect(0, 0, width, height);
        
        const maxClick = Math.max(...clicks, ...uniques, 10);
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
        
        // Helper to draw a line
        const drawLine = (values, color) => {
            ctx.beginPath();
            ctx.strokeStyle = color;
            ctx.lineWidth = 3;
            ctx.lineJoin = 'round';
            
            values.forEach((val, i) => {
                const x = padding + i * xStep;
                const y = height - padding - ((val / maxClick) * (height - padding * 2));
                if (i === 0) ctx.moveTo(x, y);
                else ctx.lineTo(x, y);
            });
            ctx.stroke();
            
            // Draw points
            ctx.fillStyle = '#1a1a2e';
            values.forEach((val, i) => {
                const x = padding + i * xStep;
                const y = height - padding - ((val / maxClick) * (height - padding * 2));
                ctx.beginPath();
                ctx.arc(x, y, 4, 0, Math.PI * 2);
                ctx.fill();
            });
        };

        // Draw the two lines
        drawLine(clicks, '#e94560'); // Total clicks (Red)
        drawLine(uniques, '#25D366'); // Unique visitors (Green)

        // Draw X-axis labels (every 5 days)
        ctx.fillStyle = '#1a1a2e';
        labels.forEach((label, i) => {
            if (i % 5 === 0 || i === labels.length - 1) {
                const x = padding + i * xStep;
                ctx.font = '10px sans-serif';
                ctx.textAlign = 'center';
                const dateParts = label.split('-');
                ctx.fillText(dateParts[1]+'/'+dateParts[2], x, height - padding + 15);
            }
        });
    }

    // Initial load
    loadChart();
    </script>
    <script src="<?= APP_URL ?>/public/assets/app.js"></script>
</body>
</html>
