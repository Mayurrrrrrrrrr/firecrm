<?php
require_once __DIR__ . '/../../config.php';

header("Content-Type: application/javascript");
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

$js = file_get_contents(__DIR__ . '/pixel.js');
$beaconUrl = APP_URL . '/t/beacon.php';

echo str_replace('{BEACON_URL}', $beaconUrl, $js);
