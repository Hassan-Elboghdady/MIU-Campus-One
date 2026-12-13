-- Dynamic Menu (Self-Referencing) Migration
-- Creates the self-referencing menus table and seeds role-based navigation trees.
BEGIN;

CREATE TABLE IF NOT EXISTS menus (
    id          SERIAL PRIMARY KEY,
    parent_id   INT NULL REFERENCES menus(id) ON DELETE CASCADE,
    role_key    VARCHAR(30) NOT NULL,
    label       VARCHAR(80) NOT NULL,
    href        VARCHAR(200) NOT NULL,
    css_class   VARCHAR(100) NOT NULL DEFAULT '',
    active_on   TEXT NOT NULL DEFAULT '',
    location    VARCHAR(20) NOT NULL DEFAULT 'both'
                CHECK (location IN ('header', 'footer', 'both')),
    sort_order  INT NOT NULL DEFAULT 0,
    is_active   BOOLEAN NOT NULL DEFAULT TRUE,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_menus_role_parent ON menus(role_key, parent_id, sort_order);

DO $$
DECLARE
    p_id INT;
BEGIN
    IF NOT EXISTS (SELECT 1 FROM menus LIMIT 1) THEN
        -- ── STUDENT ──────────────────────────────────────────────────────────
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'student', 'Home', 'home.php', '', 'home.php,index.php', 'both', 10);

        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'student', 'Campus Maps', 'map.php', '', 'map.php,emergency.php', 'header', 20)
        RETURNING id INTO p_id;
            INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
            VALUES (p_id, 'student', 'Campus Map', 'map.php', '', 'map.php', 'header', 21),
                   (p_id, 'student', 'Emergency Map', 'emergency.php', '', 'emergency.php', 'header', 22);

        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'student', 'Maintenance', 'my-reports.php', '', 'my-reports.php,report.php', 'header', 30)
        RETURNING id INTO p_id;
            INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
            VALUES (p_id, 'student', 'My Reports', 'my-reports.php', '', 'my-reports.php', 'header', 31),
                   (p_id, 'student', 'Report an Issue', 'report.php', '', 'report.php', 'header', 32);

        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'student', 'Lost & Found', 'lost-and-found.php', '', 'lost-and-found.php', 'both', 40);

        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'student', 'Report an Issue', 'report.php', 'app-nav__report-link', 'report.php', 'header', 50);

        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'student', 'Campus Map', 'map.php', '', 'map.php', 'footer', 20),
               (NULL, 'student', 'Report Issue', 'report.php', '', 'report.php', 'footer', 30),
               (NULL, 'student', 'My Reports', 'my-reports.php', '', 'my-reports.php', 'footer', 35),
               (NULL, 'student', 'Profile', 'profile.php', '', 'profile.php', 'footer', 60);

        -- ── MANAGER & SUPERVISOR ─────────────────────────────────────────────
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'manager', 'Overview', 'manager-dashboard.php', '', 'manager-dashboard.php', 'both', 10);
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'manager', 'Team', 'maintenance-team.php', '', 'maintenance-team.php', 'both', 20);
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'manager', 'Campus Maps', 'map.php', '', 'map.php,emergency.php', 'header', 30)
        RETURNING id INTO p_id;
            INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
            VALUES (p_id, 'manager', 'Campus Map', 'map.php', '', 'map.php', 'header', 31),
                   (p_id, 'manager', 'Emergency Map', 'emergency.php', '', 'emergency.php', 'header', 32);
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'manager', 'Campus Map', 'map.php', '', 'map.php', 'footer', 30),
               (NULL, 'manager', 'Emergency Map', 'emergency.php', '', 'emergency.php', 'footer', 40),
               (NULL, 'manager', 'Profile', 'profile.php', '', 'profile.php', 'footer', 50);

        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'supervisor', 'Overview', 'manager-dashboard.php', '', 'manager-dashboard.php', 'both', 10);
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'supervisor', 'Team', 'maintenance-team.php', '', 'maintenance-team.php', 'both', 20);
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'supervisor', 'Campus Maps', 'map.php', '', 'map.php,emergency.php', 'header', 30)
        RETURNING id INTO p_id;
            INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
            VALUES (p_id, 'supervisor', 'Campus Map', 'map.php', '', 'map.php', 'header', 31),
                   (p_id, 'supervisor', 'Emergency Map', 'emergency.php', '', 'emergency.php', 'header', 32);
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'supervisor', 'Campus Map', 'map.php', '', 'map.php', 'footer', 30),
               (NULL, 'supervisor', 'Emergency Map', 'emergency.php', '', 'emergency.php', 'footer', 40),
               (NULL, 'supervisor', 'Profile', 'profile.php', '', 'profile.php', 'footer', 50);

        -- ── STAFF & TECHNICIAN ───────────────────────────────────────────────
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'staff', 'Dashboard', 'staff-dashboard.php', '', 'staff-dashboard.php', 'both', 10);
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'staff', 'Tasks', 'my-tasks.php', '', 'my-tasks.php,task-details.php', 'both', 20)
        RETURNING id INTO p_id;
            INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
            VALUES (p_id, 'staff', 'My Tasks', 'my-tasks.php', '', 'my-tasks.php,task-details.php', 'header', 21),
                   (p_id, 'staff', 'Staff Overview', 'staff-dashboard.php', '', 'staff-dashboard.php', 'header', 22);
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'staff', 'Campus Maps', 'map.php', '', 'map.php,emergency.php', 'header', 30)
        RETURNING id INTO p_id;
            INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
            VALUES (p_id, 'staff', 'Campus Map', 'map.php', '', 'map.php', 'header', 31),
                   (p_id, 'staff', 'Emergency Map', 'emergency.php', '', 'emergency.php', 'header', 32);
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'staff', 'Campus Map', 'map.php', '', 'map.php', 'footer', 30),
               (NULL, 'staff', 'Emergency Map', 'emergency.php', '', 'emergency.php', 'footer', 40),
               (NULL, 'staff', 'Profile', 'profile.php', '', 'profile.php', 'footer', 50);

        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'technician', 'Dashboard', 'staff-dashboard.php', '', 'staff-dashboard.php', 'both', 10);
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'technician', 'Tasks', 'my-tasks.php', '', 'my-tasks.php,task-details.php', 'both', 20)
        RETURNING id INTO p_id;
            INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
            VALUES (p_id, 'technician', 'My Tasks', 'my-tasks.php', '', 'my-tasks.php,task-details.php', 'header', 21),
                   (p_id, 'technician', 'Staff Overview', 'staff-dashboard.php', '', 'staff-dashboard.php', 'header', 22);
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'technician', 'Campus Maps', 'map.php', '', 'map.php,emergency.php', 'header', 30)
        RETURNING id INTO p_id;
            INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
            VALUES (p_id, 'technician', 'Campus Map', 'map.php', '', 'map.php', 'header', 31),
                   (p_id, 'technician', 'Emergency Map', 'emergency.php', '', 'emergency.php', 'header', 32);
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'technician', 'Campus Map', 'map.php', '', 'map.php', 'footer', 30),
               (NULL, 'technician', 'Emergency Map', 'emergency.php', '', 'emergency.php', 'footer', 40),
               (NULL, 'technician', 'Profile', 'profile.php', '', 'profile.php', 'footer', 50);

        -- ── LOST & FOUND STAFF ───────────────────────────────────────────────
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'lost-found-staff', 'Lost & Found', 'staff-lost-found.php', '', 'staff-lost-found.php,lost-and-found.php', 'header', 10)
        RETURNING id INTO p_id;
            INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
            VALUES (p_id, 'lost-found-staff', 'L&F Workspace', 'staff-lost-found.php', '', 'staff-lost-found.php', 'header', 11),
                   (p_id, 'lost-found-staff', 'Browse & Submit', 'lost-and-found.php', '', 'lost-and-found.php', 'header', 12);
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'lost-found-staff', 'Campus Maps', 'map.php', '', 'map.php,emergency.php', 'header', 20)
        RETURNING id INTO p_id;
            INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
            VALUES (p_id, 'lost-found-staff', 'Campus Map', 'map.php', '', 'map.php', 'header', 21),
                   (p_id, 'lost-found-staff', 'Emergency Map', 'emergency.php', '', 'emergency.php', 'header', 22);
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'lost-found-staff', 'L&F Workspace', 'staff-lost-found.php', '', 'staff-lost-found.php', 'footer', 10),
               (NULL, 'lost-found-staff', 'Lost & Found', 'lost-and-found.php', '', 'lost-and-found.php', 'footer', 15),
               (NULL, 'lost-found-staff', 'Campus Map', 'map.php', '', 'map.php', 'footer', 20),
               (NULL, 'lost-found-staff', 'Emergency Map', 'emergency.php', '', 'emergency.php', 'footer', 25),
               (NULL, 'lost-found-staff', 'Profile', 'profile.php', '', 'profile.php', 'footer', 30);

        -- ── LOST & FOUND MANAGER ─────────────────────────────────────────────
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'lost-found-manager', 'L&F Verification', 'maneger-lost-found.php', '', 'maneger-lost-found.php,staff-lost-found.php,lost-and-found.php', 'header', 10)
        RETURNING id INTO p_id;
            INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
            VALUES (p_id, 'lost-found-manager', 'Manager Queue', 'maneger-lost-found.php', '', 'maneger-lost-found.php', 'header', 11),
                   (p_id, 'lost-found-manager', 'Staff Workspace', 'staff-lost-found.php', '', 'staff-lost-found.php', 'header', 12),
                   (p_id, 'lost-found-manager', 'Public Portal', 'lost-and-found.php', '', 'lost-and-found.php', 'header', 13);
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'lost-found-manager', 'Campus Maps', 'map.php', '', 'map.php,emergency.php', 'header', 20)
        RETURNING id INTO p_id;
            INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
            VALUES (p_id, 'lost-found-manager', 'Campus Map', 'map.php', '', 'map.php', 'header', 21),
                   (p_id, 'lost-found-manager', 'Emergency Map', 'emergency.php', '', 'emergency.php', 'header', 22);
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'lost-found-manager', 'L&F Verification', 'maneger-lost-found.php', '', 'maneger-lost-found.php', 'footer', 10),
               (NULL, 'lost-found-manager', 'Campus Map', 'map.php', '', 'map.php', 'footer', 20),
               (NULL, 'lost-found-manager', 'Emergency Map', 'emergency.php', '', 'emergency.php', 'footer', 25),
               (NULL, 'lost-found-manager', 'Profile', 'profile.php', '', 'profile.php', 'footer', 30);

        -- ── ADMIN ────────────────────────────────────────────────────────────
        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'admin', 'Admin Panel', 'admin-panel.php', '', 'admin-panel.php', 'both', 10);

        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'admin', 'Operations', 'manager-dashboard.php', '', 'manager-dashboard.php,maintenance-team.php,maneger-lost-found.php,staff-lost-found.php', 'header', 20)
        RETURNING id INTO p_id;
            INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
            VALUES (p_id, 'admin', 'Manager View', 'manager-dashboard.php', '', 'manager-dashboard.php', 'header', 21),
                   (p_id, 'admin', 'Maintenance Team', 'maintenance-team.php', '', 'maintenance-team.php', 'header', 22),
                   (p_id, 'admin', 'L&F Verification', 'maneger-lost-found.php', '', 'maneger-lost-found.php', 'header', 23),
                   (p_id, 'admin', 'L&F Staff View', 'staff-lost-found.php', '', 'staff-lost-found.php', 'header', 24);

        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'admin', 'Campus Maps', 'map.php', '', 'map.php,emergency.php', 'header', 30)
        RETURNING id INTO p_id;
            INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
            VALUES (p_id, 'admin', 'Campus Map', 'map.php', '', 'map.php', 'header', 31),
                   (p_id, 'admin', 'Emergency Map', 'emergency.php', '', 'emergency.php', 'header', 32);

        INSERT INTO menus (parent_id, role_key, label, href, css_class, active_on, location, sort_order)
        VALUES (NULL, 'admin', 'Manager View', 'manager-dashboard.php', '', 'manager-dashboard.php', 'footer', 20),
               (NULL, 'admin', 'L&F Portal', 'maneger-lost-found.php', '', 'maneger-lost-found.php', 'footer', 25),
               (NULL, 'admin', 'Campus Map', 'map.php', '', 'map.php', 'footer', 30),
               (NULL, 'admin', 'Profile', 'profile.php', '', 'profile.php', 'footer', 40);
    END IF;
END $$;

COMMIT;
