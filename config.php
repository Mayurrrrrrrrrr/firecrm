<?php
/**
 * Configuration file for FireCRM
 */

// Prevent direct access
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    header("HTTP/1.1 403 Forbidden");
    die("Direct access not allowed.");
}

// Application Details
define('APP_NAME', 'FireCRM');
// Adjust APP_URL to match your server setup (e.g., http://80.225.237.21/firecrm)
define('APP_URL', 'http://80.225.237.21/firecrm');

// Database Credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'firecrm');
define('DB_USER', 'root');
define('DB_PASS', 'asjhb5465%&55fss');

// CORS Validation
define('ALLOWED_ORIGINS', [
    'http://80.225.237.21',
    'https://yuktaa.com',
    'http://localhost'
]);
