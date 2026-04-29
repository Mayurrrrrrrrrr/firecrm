<?php
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/DB.php';
Auth::requireRole('admin');

$pdo = DB::getInstance();
Auth::initSession();
$csrf_token = Auth::generateCsrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !Auth::verifyCsrfToken($_POST['csrf_token'])) {
        die("CSRF validation failed.");
    }

    if (isset($_POST['action']) && $_POST['action'] === 'create_user') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'exec';

        if ($name && $email && $password && in_array($role, ['admin', 'lead', 'exec'])) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            try {
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $email, $hash, $role]);
                $_SESSION['flash'] = "User $name created successfully.";
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = "Error: Email might already exist.";
            }
        }
        header("Location: users.php");
        exit;
    }
}

$users = $pdo->query("SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - FireCRM Admin</title>
    <link rel="stylesheet" href="<?= APP_URL ?>/public/assets/style.css">
</head>
<body>
    <div class="layout">
        <nav class="sidebar">
            <h2>FireCRM Admin</h2>
            <ul>
                <li><a href="index.php">Overview</a></li>
                <li><a href="users.php" class="active">Manage Users</a></li>
                <li><a href="domains.php">Client Domains</a></li>
                <li><a href="integration.php">Integrations</a></li>
                <li><a href="<?= APP_URL ?>/public/auth/logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="content">
            <header>
                <h1>User Management</h1>
            </header>

            <?php if (isset($_SESSION['flash'])): ?>
                <div class="flash success"><?= htmlspecialchars($_SESSION['flash']) ?></div>
                <?php unset($_SESSION['flash']); ?>
            <?php endif; ?>
            <?php if (isset($_SESSION['flash_error'])): ?>
                <div class="flash error" style="background:#ffebee; color:#d32f2f; padding:1rem; border:1px solid #ffcdd2; margin-bottom:1rem;"><?= htmlspecialchars($_SESSION['flash_error']) ?></div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>

            <div class="card" style="margin-bottom: 2rem;">
                <h2>Create New User</h2>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <input type="hidden" name="action" value="create_user">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Name</label>
                            <input type="text" name="name" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" required>
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <input type="text" name="password" required>
                        </div>
                        <div class="form-group">
                            <label>Role</label>
                            <select name="role" style="width:100%; padding:0.75rem; border:1px solid #ccc; border-radius:4px;">
                                <option value="exec">Executive</option>
                                <option value="lead">Team Lead</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="form-group" style="display:flex; align-items:flex-end;">
                            <button type="submit" class="btn">Create User</button>
                        </div>
                    </div>
                </form>
            </div>

            <h2>All Users</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($u['name']) ?></strong></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td>
                                <?php if($u['role'] === 'admin'): ?>
                                    <span class="badge" style="background:#333; color:white;">Admin</span>
                                <?php elseif($u['role'] === 'lead'): ?>
                                    <span class="badge" style="background:#e94560; color:white;">Lead</span>
                                <?php else: ?>
                                    <span class="badge success">Executive</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $u['created_at'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
