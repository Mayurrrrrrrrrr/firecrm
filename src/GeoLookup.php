<?php
/**
 * IP Geolocation lookup using ip-api.com and local caching.
 */

require_once __DIR__ . '/DB.php';

class GeoLookup {
    
    /**
     * Look up geolocation for an IP address.
     * Uses local DB cache first to avoid rate limits, then calls ip-api.com if needed.
     * 
     * @param string $ip
     * @return array Contains 'city', 'region', 'country'
     */
    public static function lookup(string $ip): array {
        $default = ['city' => null, 'region' => null, 'country' => null];
        
        // Don't lookup localhost/private IPs
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return $default;
        }

        $pdo = DB::getInstance();
        
        // Check cache
        $stmt = $pdo->prepare("SELECT city, region, country FROM ip_geo_cache WHERE ip_address = ?");
        $stmt->execute([$ip]);
        $cached = $stmt->fetch();
        
        if ($cached) {
            return [
                'city' => $cached['city'],
                'region' => $cached['region'],
                'country' => $cached['country']
            ];
        }

        // Call API
        $url = "http://ip-api.com/json/" . urlencode($ip) . "?fields=city,regionName,country";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 2); // 2 second timeout so we don't hang
        $response = curl_exec($ch);
        curl_close($ch);

        if ($response) {
            $data = json_decode($response, true);
            if ($data && isset($data['country'])) {
                $city = $data['city'] ?? null;
                $region = $data['regionName'] ?? null;
                $country = $data['country'] ?? null;

                // Insert into cache
                $insert = $pdo->prepare("INSERT IGNORE INTO ip_geo_cache (ip_address, city, region, country) VALUES (?, ?, ?, ?)");
                $insert->execute([$ip, $city, $region, $country]);

                return ['city' => $city, 'region' => $region, 'country' => $country];
            }
        }

        return $default;
    }
}
