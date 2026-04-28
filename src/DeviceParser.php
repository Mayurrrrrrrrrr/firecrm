<?php
/**
 * Simple User-Agent Parser to determine device type, browser, and OS.
 */

class DeviceParser {
    
    /**
     * Parse the user agent string into an associative array.
     * 
     * @param string $userAgent
     * @return array Contains 'device_type', 'browser', 'os'
     */
    public static function parse(string $userAgent): array {
        $result = [
            'device_type' => 'Unknown',
            'browser' => 'Unknown',
            'os' => 'Unknown'
        ];

        if (empty($userAgent)) {
            return $result;
        }

        // Device Type
        if (preg_match('/(tablet|ipad|playbook)|(android(?!.*mobi))/i', $userAgent)) {
            $result['device_type'] = 'Tablet';
        } elseif (preg_match('/(Mobile|iPod|iPhone|Android|BlackBerry|IEMobile|Opera Mini)/i', $userAgent)) {
            $result['device_type'] = 'Mobile';
        } else {
            $result['device_type'] = 'Desktop';
        }

        // OS
        if (preg_match('/windows nt 10/i', $userAgent)) {
            $result['os'] = 'Windows 10/11';
        } elseif (preg_match('/windows nt/i', $userAgent)) {
            $result['os'] = 'Windows (Older)';
        } elseif (preg_match('/mac os x/i', $userAgent)) {
            $result['os'] = 'Mac OS X';
        } elseif (preg_match('/android/i', $userAgent)) {
            $result['os'] = 'Android';
        } elseif (preg_match('/linux/i', $userAgent)) {
            $result['os'] = 'Linux';
        } elseif (preg_match('/iphone os/i', $userAgent)) {
            $result['os'] = 'iOS';
        }

        // Browser
        if (preg_match('/edg/i', $userAgent)) {
            $result['browser'] = 'Edge';
        } elseif (preg_match('/chrome|crios/i', $userAgent)) {
            $result['browser'] = 'Chrome';
        } elseif (preg_match('/firefox|fxios/i', $userAgent)) {
            $result['browser'] = 'Firefox';
        } elseif (preg_match('/safari/i', $userAgent) && !preg_match('/chrome/i', $userAgent)) {
            $result['browser'] = 'Safari';
        } elseif (preg_match('/opera|opr/i', $userAgent)) {
            $result['browser'] = 'Opera';
        }

        return $result;
    }
}
