
-- CampusOne – Seed Data (Test Accounts)
-- Run AFTER schema.sql
-- Passwords are bcrypt hashes — use password_hash() in PHP


-- For now, plain text passwords are listed in comments.
-- In production, these would be hashed. The PHP register/login
-- will use password_hash() and password_verify().

-- Hash for 'student123'  = $2y$10$... (generate with PHP)
-- Hash for 'manager123'  = $2y$10$...
-- Hash for 'tech123'     = $2y$10$...
-- Hash for 'lf123'       = $2y$10$...
-- Hash for 'admin123'    = $2y$10$...
-- Hash for 'staff123'    = $2y$10$...
-- Hash for 'lf2026'      = $2y$10$...
-- Hash for 'lostfound2026' = $2y$10$...

-- ═══════════════════════════════════════
-- We'll insert with a placeholder hash.
-- Run the PHP seed script to generate real hashes.
-- ═══════════════════════════════════════

INSERT INTO users (name, email, password, role, student_id, faculty) VALUES
-- Students
('Ahmed Nasser',       'student@miuegypt.edu.eg',           'NEEDS_HASH', 'student',           '2022-00001', 'Engineering'),

-- Managers
('Sara Mahmoud',       'manager2@miuegypt.edu.eg',          'NEEDS_HASH', 'manager',            NULL, NULL),
('Manager One',        'manager@miuegypt.edu.eg',           'NEEDS_HASH', 'manager',            NULL, NULL),

-- Technicians / Staff
('Omar Khaled',        'tech@miuegypt.edu.eg',              'NEEDS_HASH', 'technician',         NULL, NULL),
('Ahmed Hassan',       'a.hassan@miu.edu.eg',               'NEEDS_HASH', 'staff',              NULL, NULL),
('Mohamed Salah',      'm.salah@miu.edu.eg',                'NEEDS_HASH', 'staff',              NULL, NULL),
('Khaled Ibrahim',     'k.ibrahim@miu.edu.eg',              'NEEDS_HASH', 'staff',              NULL, NULL),

-- Update technician specialties & phones (idempotent)
-- (Applied in Sprint 3 migration)

-- Lost & Found Staff
('Nour El-Din Fawzy',  'lostandfound@miuegypt.edu.eg',      'NEEDS_HASH', 'lost-found-staff',   NULL, NULL),
('Layla Hassan',       'lf.staff1@miuegypt.edu.eg',         'NEEDS_HASH', 'lost-found-staff',   NULL, NULL),
('Rania Mostafa',      'lf.staff2@miuegypt.edu.eg',         'NEEDS_HASH', 'lost-found-staff',   NULL, NULL),
('Tarek Fathy',        'lf.staff3@miuegypt.edu.eg',         'NEEDS_HASH', 'lost-found-staff',   NULL, NULL),

-- Lost & Found Manager
('Lost & Found Manager', 'manager.lostfound@miuegypt.edu.eg', 'NEEDS_HASH', 'lost-found-manager', NULL, NULL),

-- Admin
('Admin User',         'admin@miuegypt.edu.eg',             'NEEDS_HASH', 'admin',              NULL, NULL)

ON CONFLICT (email) DO NOTHING;

