<?php
/**
 * Bridge Redirect Handler
 * Maps /go/{slug} to the original URL.
 */

require_once __DIR__ . '/../../src/LinkManager.php';
require_once __DIR__ . '/../../src/Tracker.php';
require_once __DIR__ . '/../../config.php';

$slug = $_GET['slug'] ?? '';
if (!$slug) {
    die('Invalid link.');
}

$link = LinkManager::getLinkBySlug($slug);
if (!$link) {
    die('Link not found or inactive.');
}

$tid = Tracker::generateTid();

$vid = $_COOKIE['_vid'] ?? null;
$isReturn = false;
if ($vid) {
    $isReturn = true;
} else {
    // Generate new visitor ID
    $vid = bin2hex(random_bytes(16));
    setcookie('_vid', $vid, time() + (86400 * 365), '/');
}

// Log click synchronously (without geo)
Tracker::logClick($link['id'], $tid, $vid, $isReturn);

// Prepare the bridge page
$destinationUrl = htmlspecialchars($link['original_url']);
$tidSafe = htmlspecialchars($tid);
$beaconUrl = APP_URL . '/public/t/beacon.php';

// Turn on output buffering
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
  <meta http-equiv="refresh" content="0;url=<?= $destinationUrl ?>?tid=<?= $tidSafe ?>">
  <title>Redirecting...</title>
</head>
<body>
<script>
  // Fire BEFORE the meta refresh kicks in
  // Capture what PHP cannot: screen size and timezone
  var vid = localStorage.getItem('_vid') || '<?= htmlspecialchars($vid) ?>';
  localStorage.setItem('_vid', vid); // Ensure it's stored

  navigator.sendBeacon('<?= $beaconUrl ?>', JSON.stringify({
    action: 'fingerprint',
    tid: '<?= $tidSafe ?>',
    screen: screen.width + 'x' + screen.height,
    timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
    visitor_id: vid
  }));
</script>
</body>
</html>
<?php
// Flush output buffer to browser immediately
ob_end_flush();
flush();
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
}

// Now perform async operations (Geo Enrichment)
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
Tracker::asyncGeoEnrichment($tid, $ip);
