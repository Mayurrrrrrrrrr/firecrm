<?php
/**
 * Bridge Redirect Page
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../src/DB.php';
require_once __DIR__ . '/../../src/GeoLookup.php';
require_once __DIR__ . '/../../src/DeviceParser.php';

$pdo = DB::getInstance();

$slug = $_GET['slug'] ?? '';
if (!$slug) {
    header("HTTP/1.0 404 Not Found");
    exit("Link not found.");
}

// Fetch link details
$stmt = $pdo->prepare("SELECT l.id, l.destination_url, u.name as exec_name FROM links l JOIN users u ON l.created_by = u.id WHERE l.slug = ? AND l.is_active = 1");
$stmt->execute([$slug]);
$link = $stmt->fetch();

if (!$link) {
    header("HTTP/1.0 404 Not Found");
    exit("Link not found or disabled.");
}

$ip = $_SERVER['REMOTE_ADDR'];

// Rate limiting (30 hits / 60s)
$rateStmt = $pdo->prepare("SELECT hit_count, window_start FROM rate_limits WHERE ip_address = ?");
$rateStmt->execute([$ip]);
$rateLimit = $rateStmt->fetch();

$now = time();
if ($rateLimit) {
    $windowStart = strtotime($rateLimit['window_start']);
    if ($now - $windowStart < 60) {
        if ($rateLimit['hit_count'] >= 30) {
            http_response_code(429);
            exit("Too Many Requests");
        } else {
            $pdo->prepare("UPDATE rate_limits SET hit_count = hit_count + 1 WHERE ip_address = ?")->execute([$ip]);
        }
    } else {
        $pdo->prepare("UPDATE rate_limits SET hit_count = 1, window_start = CURRENT_TIMESTAMP WHERE ip_address = ?")->execute([$ip]);
    }
} else {
    $pdo->prepare("INSERT INTO rate_limits (ip_address) VALUES (?)")->execute([$ip]);
}

// Generate TID
$tid = 't_' . bin2hex(random_bytes(8));

// Visitor Cookie Handling
$isReturn = 0;
if (isset($_COOKIE['_vid'])) {
    $vid = preg_replace('/[^a-zA-Z0-9_-]/', '', $_COOKIE['_vid']);
    $isReturn = 1;
} else {
    // Generate UUID v4
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // set version to 0100
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // set bits 6-7 to 10
    $vid = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    setcookie('_vid', $vid, time() + (365 * 24 * 60 * 60), '/', '', false, false);
}

// Instant DB Insert (Non-blocking)
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$referrer = $_SERVER['HTTP_REFERER'] ?? '';

$deviceInfo = DeviceParser::parse($userAgent);
$deviceType = $deviceInfo['type'];
$browser = $deviceInfo['browser'];
$os = $deviceInfo['os'];

$insertStmt = $pdo->prepare("INSERT INTO clicks (link_id, visitor_id, tid, ip_address, user_agent, device_type, browser, os, referrer, is_return, clicked_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)");
$insertStmt->execute([
    $link['id'], $vid, $tid, $ip, substr($userAgent, 0, 500), $deviceType, $browser, $os, substr($referrer, 0, 500), $isReturn
]);

// Prepare output variables
$destinationUrl = htmlspecialchars($link['destination_url'], ENT_QUOTES, 'UTF-8');
$safeTid = htmlspecialchars($tid, ENT_QUOTES, 'UTF-8');
$appUrl = APP_URL;
$execSlug = urlencode(strtolower(str_replace(' ', '-', $link['exec_name'])));

ob_start();
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <meta http-equiv="refresh" content="0;url=<?= $destinationUrl ?>?tid=<?= $safeTid ?>&mtm_source=whatsapp&mtm_campaign=<?= $execSlug ?>">
  <title>Redirecting...</title>
</head>
<body>
<script>
(function() {
  // Read or generate visitor ID
  var vid = localStorage.getItem('_vid') || '';
  
  // Send fingerprint BEFORE meta refresh fires
  if (navigator.sendBeacon) {
    var data = JSON.stringify({
      action: 'fingerprint',
      tid: '<?= $safeTid ?>',
      visitor_id: vid,
      screen: screen.width + 'x' + screen.height,
      timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
      color_depth: screen.colorDepth,
      language: navigator.language
    });
    navigator.sendBeacon('<?= $appUrl ?>/t/beacon.php', new Blob([data], {type:'application/json'}));
  }
})();
</script>
</body>
</html>
<?php
ob_end_flush();
flush();

// Geo runs AFTER browser has received the page
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request(); // PHP-FPM: disconnect client, keep PHP running
}

// Now do the slow geo lookup
$geo = GeoLookup::get($ip);
$pdo->prepare("UPDATE clicks SET city = ?, region = ?, country = ? WHERE tid = ?")
    ->execute([$geo['city'], $geo['region'], $geo['country'], $tid]);
