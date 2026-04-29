-- Upgrade SQL for FireCRM Group A

-- Rate Limits table for redirect.php
CREATE TABLE IF NOT EXISTS rate_limits (
    ip_address VARCHAR(45) NOT NULL,
    hit_count INT DEFAULT 1,
    window_start TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ip_address)
);

-- Visitor Notes table
CREATE TABLE IF NOT EXISTS visitor_notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    visitor_id VARCHAR(64),
    link_id INT,
    note TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (link_id) REFERENCES links(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Add is_final to pageviews
ALTER TABLE pageviews ADD COLUMN is_final TINYINT(1) DEFAULT 0;
