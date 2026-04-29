<?php
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/DB.php';
require_once __DIR__ . '/../../src/LinkManager.php';
Auth::requireRole();

$user = Auth::getCurrentUser();
$pdo = DB::getInstance();
Auth::initSession();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !Auth::verifyCsrfToken($_POST['csrf_token'])) {
        die("CSRF Token validation failed.");
    }

    if (isset($_POST['action']) && $_POST['action'] === 'create') {
        $url = $_POST['url'] ?? '';
        $label = $_POST['label'] ?? '';
        if ($url && $label) {
            $slug = LinkManager::createLink($user['id'], $url, $label);
            $_SESSION['flash'] = "Link created! URL: " . APP_URL . "/go/" . $slug;
            header("Location: links.php");
            exit;
        }
    }
    elseif (isset($_POST['action']) && $_POST['action'] === 'toggle') {
        $linkId = (int)$_POST['link_id'];
        LinkManager::toggleStatus($linkId, $user['id']);
        $_SESSION['flash'] = "Link status updated.";
        header("Location: links.php");
        exit;
    }
}

$csrf_token = Auth::generateCsrfToken();

// Fetch all links for this user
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
$stmt->execute([$user['id']]);
$links = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Links - FireCRM</title>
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
                <h1>My Links</h1>
            </header>

            <?php if (isset($_SESSION['flash'])): ?>
                <div class="flash success"><?= htmlspecialchars($_SESSION['flash']) ?></div>
                <?php unset($_SESSION['flash']); ?>
            <?php endif; ?>

            <div class="card">
                <h2>Create New Link</h2>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <input type="hidden" name="action" value="create">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Label (e.g. 3BHK Powai)</label>
                            <input type="text" name="label" required>
                        </div>
                        <div class="form-group">
                            <label>Original URL</label>
                            <input type="url" name="url" required>
                        </div>
                        <div class="form-group" style="display:flex; align-items:flex-end;">
                            <button type="submit" class="btn">Create Link</button>
                        </div>
                    </div>
                </form>
            </div>

            <h2>All Links</h2>
            <div class="table-container">
                <table class="sortable">
                    <thead>
                        <tr>
                            <th>Label</th>
                            <th>Short URL</th>
                            <th>Clicks</th>
                            <th>Last Clicked</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($links as $link): ?>
                        <?php $shortUrl = APP_URL . "/go/" . $link['slug']; ?>
                        <tr>
                            <td>
                                <a href="activity.php?link_id=<?= $link['id'] ?>">
                                    <?= htmlspecialchars($link['label']) ?>
                                </a>
                            </td>
                            <td>
                                <div class="short-url-box" style="margin-bottom: 5px;">
                                    <input type="text" readonly value="<?= $shortUrl ?>" id="url_<?= $link['id'] ?>">
                                    <button class="btn-small" onclick="copyToClipboard('url_<?= $link['id'] ?>')">Copy</button>
                                </div>
                                <a href="https://wa.me/?text=<?= urlencode("Hi! Please find the property details here: " . $shortUrl) ?>" 
                                   target="_blank" class="btn-small success" style="background-color: #25D366; color: white; border: none; font-size: 0.8em; padding: 4px 8px;">
                                   Share on WhatsApp
                                </a>
                            </td>
                            <td><?= $link['click_count'] ?></td>
                            <td><?= $link['last_clicked'] ?: 'Never' ?></td>
                            <td>
                                <?= $link['is_active'] ? '<span class="badge success">Active</span>' : '<span class="badge error">Inactive</span>' ?>
                            </td>
                            <td>
                                <form method="POST" action="" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="link_id" value="<?= $link['id'] ?>">
                                    <button type="submit" class="btn-small secondary"><?= $link['is_active'] ? 'Disable' : 'Enable' ?></button>
                                </form>
                                <a href="activity.php?link_id=<?= $link['id'] ?>" class="btn-small">View Journey</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    <script src="<?= APP_URL ?>/public/assets/app.js"></script>
</body>
</html>
