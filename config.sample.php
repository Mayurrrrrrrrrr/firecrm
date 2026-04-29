<?php
/**
 * Configuration file for FireCRM (Sample)
 */

// Prevent direct access
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    header("HTTP/1.1 403 Forbidden");
    die("Direct access not allowed.");
}

// Application Details
define('APP_NAME', 'FireCRM');
define('APP_URL', 'http://yourdomain.com/firecrm');

// Database Credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'firecrm');
define('DB_USER', 'root');
define('DB_PASS', 'password');

// CORS Validation
define('ALLOWED_ORIGINS', [
    'http://yourdomain.com',
    'https://yourdomain.com'
]);
