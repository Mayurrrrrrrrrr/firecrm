<?php
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/DB.php';
Auth::requireRole();

$user = Auth::getCurrentUser();
$pdo = DB::getInstance();

$vid = $_GET['visitor_id'] ?? '';
if (!$vid) {
    die("Visitor ID required.");
}

// 1. Fetch all clicks globally for this visitor
$stmt = $pdo->prepare("
    SELECT c.*, l.label as link_label, u.name as exec_name 
    FROM clicks c
    JOIN links l ON c.link_id = l.id
    JOIN users u ON l.created_by = u.id
    WHERE c.visitor_id = ?
    ORDER BY c.clicked_at ASC
");
$stmt->execute([$vid]);
$clicks = $stmt->fetchAll();

if (empty($clicks)) {
    die("Visitor not found.");
}

// Extract base identity info from the first click
$firstClick = $clicks[0];
$lastClick = $clicks[count($clicks) - 1];

// 2. Fetch all pageviews globally for this visitor
$stmt = $pdo->prepare("SELECT * FROM pageviews WHERE visitor_id = ? ORDER BY pinged_at ASC");
$stmt->execute([$vid]);
$pageviews = $stmt->fetchAll();

// 3. Fetch all notes
$stmt = $pdo->prepare("
    SELECT vn.*, u.name as author, l.label as link_label 
    FROM visitor_notes vn
    JOIN users u ON vn.created_by = u.id
    LEFT JOIN links l ON vn.link_id = l.id
    WHERE vn.visitor_id = ?
    ORDER BY vn.created_at DESC
");
$stmt->execute([$vid]);
$notes = $stmt->fetchAll();

// 4. Calculate stats and Engagement score
$uniqueLinks = count(array_unique(array_column($clicks, 'link_id')));
$totalPages = count($pageviews);
$totalTime = array_sum(array_column($pageviews, 'time_spent_seconds'));
$hasReturn = in_array(1, array_column($clicks, 'is_return'));

$score = 0;
$score += min(30, $uniqueLinks * 10);
$score += min(30, $totalPages * 5);
$score += min(20, floor($totalTime / 10));
if ($hasReturn) $score += 20;

$scoreBadgeClass = 'badge-cold';
$scoreLabel = 'Cold';
if ($score > 30 && $score <= 60) {
    $scoreBadgeClass = 'badge-warm';
    $scoreLabel = 'Warm';
} elseif ($score > 60) {
    $scoreBadgeClass = 'badge-hot';
    $scoreLabel = 'Hot';
}

// 5. Merge clicks and pageviews into a single timeline sorted by time
$timeline = [];
foreach ($clicks as $c) {
    $timeline[] = [
        'type' => 'click',
        'time' => strtotime($c['clicked_at']),
        'display_time' => $c['clicked_at'],
        'data' => $c
    ];
}
foreach ($pageviews as $pv) {
    $timeline[] = [
        'type' => 'pageview',
        'time' => strtotime($pv['pinged_at']),
        'display_time' => $pv['pinged_at'],
        'data' => $pv
    ];
}
usort($timeline, function($a, $b) {
    return $a['time'] <=> $b['time'];
});

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Profile - FireCRM</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/public/assets/style.css">
    <script>
        function saveNote(vid) {
            const noteText = document.getElementById('new_note').value;
            if(!noteText) return;
            
            fetch('<?= APP_URL ?>/public/api/save_note.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ visitor_id: vid, link_id: null, note: noteText })
            }).then(r => r.json()).then(res => {
                if(res.success) {
                    window.location.reload();
                } else {
                    alert('Error saving note.');
                }
            });
        }
    </script>
</head>
<body>
    <div class="layout">
        <nav class="sidebar">
            <h2>FireCRM</h2>
            <ul>
                <li><a href="index.php">Overview</a></li>
                <li><a href="links.php">My Links</a></li>
                <?php if ($user['role'] === 'lead'): ?>
                <li><a href="<?= APP_URL ?>/public/dashboard/index.php">Lead Dashboard</a></li>
                <?php endif; ?>
                <li><a href="<?= APP_URL ?>/public/auth/logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="content">
            <header>
                <h1>Customer Profile: <?= htmlspecialchars(substr($vid, -8)) ?></h1>
                <button onclick="window.history.back()" class="btn-small secondary">&larr; Back</button>
            </header>

            <div class="card visitor-card">
                <h2>Identity & Engagement</h2>
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                    <div style="flex:1; min-width: 250px;">
                        <p><strong>Visitor ID:</strong> <?= htmlspecialchars($vid) ?></p>
                        <p><strong>Location:</strong> <?= htmlspecialchars($firstClick['city'] ?: 'Unknown') ?>, <?= htmlspecialchars($firstClick['country'] ?: '') ?> (<?= htmlspecialchars($firstClick['timezone']) ?>)</p>
                        <p><strong>Device:</strong> <?= htmlspecialchars($firstClick['device_type']) ?> | <?= htmlspecialchars($firstClick['os']) ?> | <?= htmlspecialchars($firstClick['browser']) ?> | <?= htmlspecialchars($firstClick['screen_res']) ?></p>
                        <p><strong>IP Address:</strong> <?= htmlspecialchars($firstClick['ip_address']) ?></p>
                    </div>
                    <div style="flex:1; min-width: 250px;">
                        <p><strong>First Seen:</strong> <?= htmlspecialchars($firstClick['clicked_at']) ?></p>
                        <p><strong>Last Seen:</strong> <?= htmlspecialchars($lastClick['clicked_at']) ?></p>
                        <p><strong>Total Link Clicks:</strong> <?= count($clicks) ?> (<?= $uniqueLinks ?> unique)</p>
                        <p><strong>Total Pageviews:</strong> <?= $totalPages ?></p>
                        <p><strong>Total Time Spent:</strong> <?= gmdate("H:i:s", $totalTime) ?></p>
                    </div>
                    <div style="flex:1; text-align: center; min-width: 150px;">
                        <div style="font-size: 1.2em; margin-bottom: 10px;">Engagement Score</div>
                        <div style="font-size: 3em; font-weight: bold;"><?= $score ?></div>
                        <div class="badge <?= $scoreBadgeClass ?>" style="font-size: 1.2em; padding: 5px 15px;"><?= $scoreLabel ?> Lead</div>
                    </div>
                </div>
            </div>

            <div class="card">
                <h2>Notes</h2>
                <div style="margin-bottom: 15px;">
                    <textarea id="new_note" placeholder="Add a global note for this customer..." style="width: 100%; height: 60px; background: #2a2a3c; color: white; border: 1px solid #444; border-radius: 4px; padding: 8px; margin-bottom: 5px;"></textarea>
                    <button onclick="saveNote('<?= htmlspecialchars($vid) ?>')" class="btn">Save Note</button>
                </div>
                <div class="notes-list">
                    <?php if (empty($notes)): ?>
                        <p style="color:#aaa;">No notes added yet.</p>
                    <?php else: ?>
                        <?php foreach ($notes as $note): ?>
                            <div style="background: #1a1a2e; padding: 10px; border-left: 3px solid #e94560; margin-bottom: 10px;">
                                <div style="font-size: 0.8em; color: #888; margin-bottom: 5px;">
                                    <strong><?= htmlspecialchars($note['author']) ?></strong> • <?= $note['created_at'] ?> 
                                    <?= $note['link_label'] ? " (on link: {$note['link_label']})" : "" ?>
                                </div>
                                <div><?= nl2br(htmlspecialchars($note['note'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <h2>Full Journey Timeline</h2>
                <div class="journey-timeline">
                    <?php foreach ($timeline as $event): ?>
                        <div class="timeline-item" style="border-left-color: <?= $event['type'] === 'click' ? '#25D366' : '#e94560' ?>;">
                            <?php if ($event['type'] === 'click'): ?>
                                <div class="timeline-title" style="color: #25D366;">🚀 Clicked Link: <?= htmlspecialchars($event['data']['link_label']) ?></div>
                                <div class="timeline-meta">Shared by <?= htmlspecialchars($event['data']['exec_name']) ?></div>
                            <?php else: ?>
                                <div class="timeline-title">📄 Viewed: <?= htmlspecialchars($event['data']['page_title'] ?: $event['data']['page_url']) ?></div>
                                <div class="timeline-meta" style="word-break: break-all;">
                                    URL: <a href="<?= htmlspecialchars($event['data']['page_url']) ?>" target="_blank" style="color:var(--accent-color)"><?= htmlspecialchars($event['data']['page_url']) ?></a>
                                </div>
                                <div class="timeline-stats">
                                    <span class="stat">⏱ Time: <?= $event['data']['time_spent_seconds'] ?>s</span>
                                    <span class="stat">📜 Scroll: <?= $event['data']['scroll_depth_pct'] ?>%</span>
                                </div>
                            <?php endif; ?>
                            <div style="font-size: 0.8em; color: #aaa; margin-top: 5px;"><?= $event['display_time'] ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </main>
    </div>
</body>
</html>
