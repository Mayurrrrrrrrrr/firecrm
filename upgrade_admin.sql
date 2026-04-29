-- Upgrade SQL for FireCRM Admin & Domains

-- 1. Alter users table to support the 'admin' role
ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'lead', 'exec') NOT NULL DEFAULT 'exec';

-- 2. Create client_domains table
CREATE TABLE IF NOT EXISTS client_domains (
    id INT AUTO_INCREMENT PRIMARY KEY,
    domain VARCHAR(255) NOT NULL,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active TINYINT(1) DEFAULT 1,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- 3. Insert default admin user (Password: password)
INSERT INTO users (name, email, password_hash, role) 
VALUES ('Super Admin', 'admin@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin')
ON DUPLICATE KEY UPDATE role = 'admin';
