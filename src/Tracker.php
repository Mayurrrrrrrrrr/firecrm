<?php
/**
 * Tracks clicks and handles tracking logic.
 */

require_once __DIR__ . '/DB.php';
require_once __DIR__ . '/DeviceParser.php';
require_once __DIR__ . '/GeoLookup.php';

class Tracker {
    
    /**
     * Generate a unique tracking ID
     * @return string
     */
    public static function generateTid(): string {
        return 't_' . bin2hex(random_bytes(8));
    }

    /**
     * Log a new click and optionally enrich it with Geo data.
     * Call this before outputting the redirect HTML.
     * 
     * @param int $linkId
     * @param string $tid
     * @param string $visitorId
     * @param bool $isReturn
     */
    public static function logClick(int $linkId, string $tid, string $visitorId, bool $isReturn): void {
        $pdo = DB::getInstance();
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $referrer = $_SERVER['HTTP_REFERER'] ?? '';
        
        $deviceInfo = DeviceParser::parse($ua);

        $stmt = $pdo->prepare("
            INSERT INTO clicks (
                link_id, visitor_id, tid, ip_address, 
                device_type, browser, os, referrer, user_agent, is_return
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $linkId, 
            $visitorId, 
            $tid, 
            $ip,
            $deviceInfo['device_type'],
            $deviceInfo['browser'],
            $deviceInfo['os'],
            $referrer,
            $ua,
            $isReturn ? 1 : 0
        ]);
    }

    /**
     * Perform async geo enrichment for a given tid.
     * This should be called AFTER outputting the HTML to the browser and flushing output buffers.
     * 
     * @param string $tid
     * @param string $ip
     */
    public static function asyncGeoEnrichment(string $tid, string $ip): void {
        $geo = GeoLookup::lookup($ip);
        
        if ($geo['country']) {
            $pdo = DB::getInstance();
            $stmt = $pdo->prepare("UPDATE clicks SET city = ?, region = ?, country = ? WHERE tid = ?");
            $stmt->execute([$geo['city'], $geo['region'], $geo['country'], $tid]);
        }
    }
}
