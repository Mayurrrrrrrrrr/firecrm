<?php
/**
 * Authentication and Session Management
 */

require_once __DIR__ . '/DB.php';

class Auth {
    
    /**
     * Start session if not already started
     */
    public static function initSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Generate and store a CSRF token
     * 
     * @return string
     */
    public static function generateCsrfToken(): string {
        self::initSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Verify a CSRF token
     * 
     * @param string $token
     * @return bool
     */
    public static function verifyCsrfToken(string $token): bool {
        self::initSession();
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            return false;
        }
        // Regenerate token after successful verification to prevent reuse
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return true;
    }

    /**
     * Attempt to log in a user
     * 
     * @param string $email
     * @param string $password
     * @return bool True on success, false on failure
     */
    public static function login(string $email, string $password): bool {
        self::initSession();
        $pdo = DB::getInstance();
        
        $stmt = $pdo->prepare("SELECT id, name, email, password_hash, role FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Regenerate session ID to prevent session fixation
            session_regenerate_id(true);
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            return true;
        }
        return false;
    }

    /**
     * Log out the current user
     */
    public static function logout(): void {
        self::initSession();
        $_SESSION = [];
        session_destroy();
    }

    /**
     * Check if a user is currently logged in
     * 
     * @return bool
     */
    public static function isLoggedIn(): bool {
        self::initSession();
        return isset($_SESSION['user_id']);
    }

    /**
     * Require a specific role to access a page. 
     * Redirects to login or panel if unauthorized.
     * 
     * @param string|null $role Expected role ('exec', 'lead'). If null, just requires login.
     */
    public static function requireRole(?string $role = null): void {
        self::initSession();
        
        if (!self::isLoggedIn()) {
            header("Location: " . APP_URL . "/public/auth/login.php");
            exit;
        }

        if ($role !== null && $_SESSION['user_role'] !== $role) {
            // Redirect based on their actual role if they don't match the required role
            if ($_SESSION['user_role'] === 'admin') {
                header("Location: " . APP_URL . "/public/admin/index.php");
            } elseif ($_SESSION['user_role'] === 'lead') {
                header("Location: " . APP_URL . "/public/dashboard/index.php");
            } else {
                header("Location: " . APP_URL . "/public/panel/index.php");
            }
            exit;
        }
    }

    /**
     * Get current user details from session
     * 
     * @return array|null
     */
    public static function getCurrentUser(): ?array {
        self::initSession();
        if (self::isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'name' => $_SESSION['user_name'],
                'role' => $_SESSION['user_role']
            ];
        }
        return null;
    }
}
