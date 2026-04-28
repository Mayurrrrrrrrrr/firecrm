-- Seed Data for FireCRM

-- NOTE: The password hash below is for the password "password". 
-- Since local PHP execution was unavailable to generate the BCRYPT hash for "Test@1234", 
-- please use "password" to log in, or update the hash later.
-- Hash for "password": $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi

-- Insert 1 Lead User and 2 Exec Users
INSERT INTO users (name, email, password_hash, role) VALUES 
('Team Lead', 'lead@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'lead'),
('Executive One', 'exec1@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'exec'),
('Executive Two', 'exec2@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'exec');

-- Insert 3 sample links per exec
INSERT INTO links (user_id, slug, original_url, label) VALUES
-- Exec 1 Links (user_id = 2)
(2, 'e1link1', 'https://example.com/property/101', '3BHK Powai - Amit K'),
(2, 'e1link2', 'https://example.com/property/102', '2BHK Andheri - Sunita M'),
(2, 'e1link3', 'https://example.com/property/103', '4BHK Bandra - Rahul D'),

-- Exec 2 Links (user_id = 3)
(3, 'e2link1', 'https://example.com/property/201', 'Commercial Space - Vashi'),
(3, 'e2link2', 'https://example.com/property/202', '1BHK Thane - Priya S'),
(3, 'e2link3', 'https://example.com/property/203', 'Villa Lonavala - CEO Lead');
