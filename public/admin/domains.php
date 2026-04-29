<?php
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/DB.php';
Auth::requireRole('admin');

$pdo = DB::getInstance();
Auth::initSession();
$csrf_token = Auth::generateCsrfToken();
$user = Auth::getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !Auth::verifyCsrfToken($_POST['csrf_token'])) {
        die("CSRF validation failed.");
    }

    if (isset($_POST['action']) && $_POST['action'] === 'add_domain') {
        $domain = trim($_POST['domain'] ?? '');
        // Validate URL format roughly or sanitize
        if (!preg_match("~^(?:f|ht)tps?://~i", $domain)) {
            $domain = "https://" . $domain;
        }
        $domain = rtrim($domain, '/');
        
        if ($domain) {
            $stmt = $pdo->prepare("INSERT INTO client_domains (domain, created_by) VALUES (?, ?)");
            $stmt->execute([$domain, $user['id']]);
            $_SESSION['flash'] = "Domain whitelisted successfully.";
        }
        header("Location: domains.php");
        exit;
    }
    elseif (isset($_POST['action']) && $_POST['action'] === 'toggle') {
        $did = (int)$_POST['domain_id'];
        $pdo->prepare("UPDATE client_domains SET is_active = NOT is_active WHERE id = ?")->execute([$did]);
        $_SESSION['flash'] = "Domain status updated.";
        header("Location: domains.php");
        exit;
    }
}

$domains = $pdo->query("
    SELECT cd.*, u.name as creator 
    FROM client_domains cd 
    LEFT JOIN users u ON cd.created_by = u.id 
    ORDER BY cd.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Domains - FireCRM Admin</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/public/assets/style.css">
</head>
<body>
    <div class="layout">
        <nav class="sidebar">
            <h2>FireCRM Admin</h2>
            <ul>
                <li><a href="index.php">Overview</a></li>
                <li><a href="users.php">Manage Users</a></li>
                <li><a href="domains.php" class="active">Client Domains</a></li>
                <li><a href="integration.php">Integrations</a></li>
                <li><a href="<?= APP_URL ?>/public/auth/logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="content">
            <header>
                <h1>Client Domains (CORS Whitelist)</h1>
            </header>

            <div class="flash" style="background: #e3f2fd; color: #1565c0; border: 1px solid #bbdefb; margin-bottom: 1rem;">
                <strong>ℹ️ Important:</strong> For the pixel to successfully send data from a client's website to FireCRM, their domain must be whitelisted here. Include `http://` or `https://`.
            </div>

            <?php if (isset($_SESSION['flash'])): ?>
                <div class="flash success"><?= htmlspecialchars($_SESSION['flash']) ?></div>
                <?php unset($_SESSION['flash']); ?>
            <?php endif; ?>

            <div class="card" style="margin-bottom: 2rem;">
                <h2>Whitelist New Domain</h2>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <input type="hidden" name="action" value="add_domain">
                    
                    <div class="form-row">
                        <div class="form-group" style="flex:3;">
                            <label>Website URL (e.g., https://client-site.com)</label>
                            <input type="url" name="domain" placeholder="https://" required>
                        </div>
                        <div class="form-group" style="flex:1; display:flex; align-items:flex-end;">
                            <button type="submit" class="btn" style="width:100%;">Add Domain</button>
                        </div>
                    </div>
                </form>
            </div>

            <h2>Whitelisted Domains</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Domain</th>
                            <th>Added By</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($domains as $d): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($d['domain']) ?></strong></td>
                            <td><?= htmlspecialchars($d['creator'] ?: 'System') ?></td>
                            <td>
                                <?= $d['is_active'] ? '<span class="badge success">Active</span>' : '<span class="badge error">Disabled</span>' ?>
                            </td>
                            <td>
                                <form method="POST" action="" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="domain_id" value="<?= $d['id'] ?>">
                                    <button type="submit" class="btn-small secondary"><?= $d['is_active'] ? 'Disable' : 'Enable' ?></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($domains)): ?>
                        <tr><td colspan="4">No domains whitelisted yet. The pixel will block all external requests!</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
