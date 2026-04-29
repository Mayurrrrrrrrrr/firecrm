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
$stmt = $pdo->prepare("SELECT * FROM clicks WHERE link_id = ? ORDER BY clicked_at DESC");
$stmt->execute([$linkId]);
$clicks = $stmt->fetchAll();

// Group by visitor_id
$sessions = [];
foreach ($clicks as $c) {
    $vid = $c['visitor_id'];
    if (!$vid) $vid = 'unknown_' . $c['id'];
    
    if (!isset($sessions[$vid])) {
        $sessions[$vid] = [
            'visitor_id' => $vid,
            'first_seen' => $c['clicked_at'],
            'city' => $c['city'],
            'device' => $c['device_type'],
            'browser' => $c['browser'],
            'os' => $c['os'],
            'screen' => $c['screen_res'],
            'timezone' => $c['timezone'],
            'is_return' => $c['is_return'],
            'pageviews' => [],
            'total_time' => 0,
            'max_scroll' => 0,
            'is_hot_lead' => false
        ];
    }
}

// Fetch pageviews for these visitors
if (count($sessions) > 0) {
    $vids = array_filter(array_keys($sessions), function($v) { return strpos($v, 'unknown_') !== 0; });
    if (count($vids) > 0) {
        $inQuery = implode(',', array_fill(0, count($vids), '?'));
        $stmt = $pdo->prepare("SELECT * FROM pageviews WHERE visitor_id IN ($inQuery) ORDER BY pinged_at ASC");
        $stmt->execute(array_values($vids));
        $allPageviews = $stmt->fetchAll();
        
        foreach ($allPageviews as $pv) {
            $vid = $pv['visitor_id'];
            $sessions[$vid]['pageviews'][] = $pv;
            $sessions[$vid]['total_time'] += $pv['time_spent_seconds'];
            if ($pv['scroll_depth_pct'] > $sessions[$vid]['max_scroll']) {
                $sessions[$vid]['max_scroll'] = $pv['scroll_depth_pct'];
            }
        }
    }
}

// Evaluate Hot Lead Status
foreach ($sessions as &$s) {
    if (count($s['pageviews']) >= 3 && $s['total_time'] >= 60 && $s['max_scroll'] >= 70) {
        $s['is_hot_lead'] = true;
    }
}
unset($s);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Journey - FireCRM</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/public/assets/style.css">
    <script>
        function saveNote(vid, linkId) {
            const noteText = document.getElementById('note_' + vid).value;
            if(!noteText) return;
            
            fetch('<?= APP_URL ?>/public/api/save_note.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ visitor_id: vid, link_id: linkId, note: noteText })
            }).then(r => r.json()).then(res => {
                if(res.success) {
                    alert('Note saved!');
                    document.getElementById('note_' + vid).value = '';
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
                <div class="card visitor-card">
                    <div class="journey-header">
                        <div>
                            <strong>Visitor:</strong> <?= htmlspecialchars(substr($vid, 0, 8)) ?>... 
                            <?php if ($session['is_return']): ?>
                                <span class="badge success">Return Visitor</span>
                            <?php endif; ?>
                            <?php if ($session['is_hot_lead']): ?>
                                <span class="badge badge-hot-lead">🔥 Hot Lead</span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <a href="customer.php?visitor_id=<?= urlencode($vid) ?>" class="btn-small secondary">View Profile</a>
                        </div>
                    </div>
                    
                    <div class="visitor-details" style="font-size: 0.9em; color: #888; margin-top: 10px;">
                        <span>📍 <?= htmlspecialchars($session['city'] ?: 'Unknown City') ?></span> | 
                        <span>📱 <?= htmlspecialchars($session['device']) ?> / <?= htmlspecialchars($session['browser']) ?> / <?= htmlspecialchars($session['os']) ?></span> |
                        <span>🖥 <?= htmlspecialchars($session['screen'] ?: 'Unknown res') ?></span> |
                        <span>🕒 <?= htmlspecialchars($session['first_seen']) ?> (<?= htmlspecialchars($session['timezone'] ?: 'Unknown TZ') ?>)</span>
                        <br>
                        <strong>Total Session Duration: <?= gmdate("H:i:s", $session['total_time']) ?></strong>
                    </div>

                    <div class="journey-timeline" style="margin-top: 20px;">
                        <?php if (empty($session['pageviews'])): ?>
                            <div class="timeline-item empty">
                                <em>Clicked link, but no on-site activity tracked.</em>
                            </div>
                        <?php else: ?>
                            <?php foreach ($session['pageviews'] as $pv): ?>
                            <div class="timeline-item">
                                <div class="timeline-title"><?= htmlspecialchars($pv['page_title'] ?: $pv['page_url']) ?></div>
                                <div class="timeline-meta" style="margin-bottom: 8px;">
                                    URL: <a href="<?= htmlspecialchars($pv['page_url']) ?>" target="_blank" style="color:var(--accent-color)"><?= htmlspecialchars((strlen($pv['page_url']) > 50) ? substr($pv['page_url'], 0, 47).'...' : $pv['page_url']) ?></a>
                                </div>
                                <div class="timeline-stats">
                                    <span class="stat">⏱ Time: <?= $pv['time_spent_seconds'] ?>s</span>
                                    <span class="stat">📅 <?= htmlspecialchars($pv['pinged_at']) ?></span>
                                </div>
                                <div class="scroll-bar-track" style="margin-top: 5px; background: #333; height: 6px; border-radius: 3px; width: 100%; overflow: hidden;">
                                    <div class="scroll-bar-fill" style="background: #e94560; height: 100%; width: <?= $pv['scroll_depth_pct'] ?>%;"></div>
                                </div>
                                <div style="font-size: 0.8em; color: #aaa; text-align: right; margin-top: 2px;">Scroll: <?= $pv['scroll_depth_pct'] ?>%</div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="note-section" style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #333;">
                        <textarea id="note_<?= $vid ?>" placeholder="Add a note about this visitor..." style="width: 100%; height: 60px; margin-bottom: 10px; background: #2a2a3c; color: white; border: 1px solid #444; border-radius: 4px; padding: 8px;"></textarea>
                        <button onclick="saveNote('<?= htmlspecialchars($vid) ?>', <?= $link['id'] ?>)" class="btn-small">Save Note</button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>
    <script src="<?= APP_URL ?>/public/assets/app.js"></script>
</body>
</html>
