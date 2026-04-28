<?php
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/DB.php';
Auth::requireRole();

$user = Auth::getCurrentUser();
$pdo = DB::getInstance();

$linkId = (int)($_GET['link_id'] ?? 0);

// Verify ownership (or allow lead)
$stmt = $pdo->prepare("SELECT * FROM links WHERE id = ?");
$stmt->execute([$linkId]);
$link = $stmt->fetch();

if (!$link || ($link['user_id'] != $user['id'] && $user['role'] !== 'lead')) {
    die("Link not found or unauthorized.");
}

// Get all clicks for this link
$stmt = $pdo->prepare("
    SELECT * FROM clicks 
    WHERE link_id = ? 
    ORDER BY clicked_at DESC
");
$stmt->execute([$linkId]);
$clicks = $stmt->fetchAll();

// Group by visitor_id
$sessions = [];
foreach ($clicks as $c) {
    $vid = $c['visitor_id'];
    if (!$vid) $vid = 'unknown_' . $c['id']; // Fallback
    
    if (!isset($sessions[$vid])) {
        $sessions[$vid] = [
            'visitor_id' => $vid,
            'first_seen' => $c['clicked_at'],
            'city' => $c['city'],
            'device' => $c['device_type'] . ' / ' . $c['browser'],
            'is_return' => $c['is_return'],
            'pageviews' => []
        ];
    }
}

// Fetch pageviews for these visitors
if (count($sessions) > 0) {
    // Only query known visitor IDs
    $vids = array_filter(array_keys($sessions), function($v) { return strpos($v, 'unknown_') !== 0; });
    
    if (count($vids) > 0) {
        $inQuery = implode(',', array_fill(0, count($vids), '?'));
        $stmt = $pdo->prepare("SELECT * FROM pageviews WHERE visitor_id IN ($inQuery) ORDER BY pinged_at ASC");
        $stmt->execute(array_values($vids));
        $allPageviews = $stmt->fetchAll();
        
        foreach ($allPageviews as $pv) {
            $sessions[$pv['visitor_id']]['pageviews'][] = $pv;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Journey - FireCRM</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/public/assets/style.css">
</head>
<body>
    <div class="layout">
        <nav class="sidebar">
            <h2>FireCRM</h2>
            <ul>
                <li><a href="index.php">Overview</a></li>
                <li><a href="links.php" class="active">My Links</a></li>
                <?php if ($user['role'] === 'lead'): ?>
                <li><a href="<?= APP_URL ?>/public/dashboard/index.php">Lead Dashboard</a></li>
                <?php endif; ?>
                <li><a href="<?= APP_URL ?>/public/auth/logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="content">
            <header>
                <h1>Customer Journey: <?= htmlspecialchars($link['label']) ?></h1>
                <a href="links.php" class="btn-small secondary">&larr; Back to Links</a>
            </header>

            <?php if (empty($sessions)): ?>
                <p>No clicks tracked for this link yet.</p>
            <?php else: ?>
                <?php foreach ($sessions as $vid => $session): ?>
                <div class="card journey-card">
                    <div class="journey-header">
                        <div>
                            <strong>Visitor:</strong> <?= htmlspecialchars(substr($vid, 0, 8)) ?>... 
                            <?php if ($session['is_return']): ?>
                                <span class="badge success">Return Visitor</span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <span>📍 <?= htmlspecialchars($session['city'] ?: 'Unknown City') ?></span> | 
                            <span>💻 <?= htmlspecialchars($session['device']) ?></span> |
                            <span>🕒 <?= htmlspecialchars($session['first_seen']) ?></span>
                        </div>
                    </div>
                    
                    <div class="journey-timeline">
                        <?php if (empty($session['pageviews'])): ?>
                            <div class="timeline-item empty">
                                <em>Clicked link, but no on-site activity tracked (Pixel not fired).</em>
                            </div>
                        <?php else: ?>
                            <?php foreach ($session['pageviews'] as $pv): ?>
                            <div class="timeline-item">
                                <div class="timeline-title"><?= htmlspecialchars($pv['page_title'] ?: $pv['page_url']) ?></div>
                                <div class="timeline-meta">
                                    URL: <a href="<?= htmlspecialchars($pv['page_url']) ?>" target="_blank" style="color:var(--accent-color)"><?= htmlspecialchars($pv['page_url']) ?></a>
                                </div>
                                <div class="timeline-stats">
                                    <span class="stat">⏱ Time Spent: <?= $pv['time_spent_seconds'] ?>s</span>
                                    <span class="stat">📜 Scroll Depth: <?= $pv['scroll_depth_pct'] ?>%</span>
                                    <span class="stat">📅 <?= htmlspecialchars($pv['pinged_at']) ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>
    <script src="<?= APP_URL ?>/public/assets/app.js"></script>
</body>
</html>
