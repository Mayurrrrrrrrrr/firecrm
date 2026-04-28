<?php
/**
 * Manages creation and retrieval of tracking links.
 */

require_once __DIR__ . '/DB.php';

class LinkManager {
    
    /**
     * Create a new tracking link for a user
     * 
     * @param int $userId
     * @param string $originalUrl
     * @param string $label
     * @return string The generated slug
     */
    public static function createLink(int $userId, string $originalUrl, string $label): string {
        $pdo = DB::getInstance();
        $slug = null;
        
        // Ensure slug is unique
        while ($slug === null) {
            $candidate = bin2hex(random_bytes(4)); // 8 chars
            $stmt = $pdo->prepare("SELECT id FROM links WHERE slug = ?");
            $stmt->execute([$candidate]);
            if (!$stmt->fetch()) {
                $slug = $candidate;
            }
        }

        $stmt = $pdo->prepare("INSERT INTO links (user_id, slug, original_url, label) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $slug, $originalUrl, $label]);

        return $slug;
    }

    /**
     * Get link details by slug
     * 
     * @param string $slug
     * @return array|null
     */
    public static function getLinkBySlug(string $slug): ?array {
        $pdo = DB::getInstance();
        $stmt = $pdo->prepare("SELECT * FROM links WHERE slug = ? AND is_active = 1");
        $stmt->execute([$slug]);
        $link = $stmt->fetch();
        return $link ?: null;
    }

    /**
     * Toggle active status of a link
     * 
     * @param int $linkId
     * @param int $userId (for authorization)
     */
    public static function toggleStatus(int $linkId, int $userId): void {
        $pdo = DB::getInstance();
        $stmt = $pdo->prepare("UPDATE links SET is_active = NOT is_active WHERE id = ? AND user_id = ?");
        $stmt->execute([$linkId, $userId]);
    }
}
