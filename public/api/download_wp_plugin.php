<?php
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../config.php';

Auth::requireRole('admin');

$pixelUrl = APP_URL . '/public/t/pixel.php';

// The PHP code for the WordPress plugin
$pluginPhp = "<?php
/**
 * Plugin Name: FireCRM Pixel Tracking
 * Plugin URI:  " . APP_URL . "
 * Description: Automatically injects the FireCRM tracking pixel into the website header.
 * Version:     1.0.0
 * Author:      FireCRM System
 */

if (!defined('ABSPATH')) {
    exit;
}

function firecrm_inject_pixel() {
    echo \"\\n<!-- FireCRM Pixel -->\\n\";
    echo \"<script src='{$pixelUrl}' async></script>\\n\";
    echo \"<!-- End FireCRM Pixel -->\\n\";
}

add_action('wp_head', 'firecrm_inject_pixel', 99);
";

// Create a temporary file to hold the zip
$tmpFile = tempnam(sys_get_temp_dir(), 'firecrm_wp_');
$zip = new ZipArchive();

if ($zip->open($tmpFile, ZipArchive::CREATE) !== TRUE) {
    die("Could not create zip archive.");
}

// Add the plugin file inside a directory structure
$zip->addFromString('firecrm-pixel/firecrm-pixel.php', $pluginPhp);
$zip->close();

// Send headers to force download
header('Content-Type: application/zip');
header('Content-disposition: attachment; filename="firecrm-pixel.zip"');
header('Content-Length: ' . filesize($tmpFile));

// Output the file and delete the temp file
readfile($tmpFile);
unlink($tmpFile);
exit;
