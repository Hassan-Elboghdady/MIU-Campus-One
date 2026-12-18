-- 1. USERS

CREATE TABLE IF NOT EXISTS users (
    id              SERIAL PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    email           VARCHAR(150) NOT NULL UNIQUE,
    password        VARCHAR(255) NOT NULL,  -- bcrypt hash
    role            VARCHAR(30) NOT NULL DEFAULT 'student'
                    CHECK (role IN ('student','staff','technician','manager',
                                    'lost-found-staff','lost-found-manager','admin')),
    student_id      VARCHAR(20) DEFAULT NULL,
    faculty         VARCHAR(100) DEFAULT NULL,
    specialty       VARCHAR(100) DEFAULT NULL,
    availability    VARCHAR(20) NOT NULL DEFAULT 'available'
                    CHECK (availability IN ('available','on_duty','busy','off_shift')),
    phone           VARCHAR(30) DEFAULT NULL,
    avatar_url      TEXT DEFAULT NULL,
    notif_maintenance   BOOLEAN NOT NULL DEFAULT TRUE,
    notif_lost_found    BOOLEAN NOT NULL DEFAULT TRUE,
    notif_announcements BOOLEAN NOT NULL DEFAULT FALSE,
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. PASSWORD RESET TOKENS

CREATE TABLE IF NOT EXISTS password_resets (
    id              SERIAL PRIMARY KEY,
    user_id         INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token           VARCHAR(64) NOT NULL UNIQUE,
    expires_at      TIMESTAMP NOT NULL,
    used            BOOLEAN DEFAULT FALSE,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2B. REMEMBER ME TOKENS

CREATE TABLE IF NOT EXISTS remember_tokens (
    id              SERIAL PRIMARY KEY,
    user_id         INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    selector        VARCHAR(24) NOT NULL UNIQUE,
    token_hash      VARCHAR(64) NOT NULL,
    expires_at      TIMESTAMP NOT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2C. SHARED PHP SESSIONS (required when SESSION_DRIVER=pgsql)

CREATE TABLE IF NOT EXISTS campusone_sessions (
    session_id      VARCHAR(128) PRIMARY KEY,
    payload         TEXT NOT NULL,
    last_activity   BIGINT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_campusone_sessions_last_activity
    ON campusone_sessions (last_activity);

-- 3. MAINTENANCE REPORTS

CREATE TABLE IF NOT EXISTS reports (
    id              SERIAL PRIMARY KEY,
    ticket_id       VARCHAR(20) NOT NULL UNIQUE,  -- RPT-2026-0001
    student_id      INT NOT NULL REFERENCES users(id),
    title           VARCHAR(200) NOT NULL,
    description     TEXT NOT NULL,
    category        VARCHAR(30) NOT NULL
                    CHECK (category IN ('electrical','plumbing','hvac','structural',
                                        'cleaning','furniture','network','carpentry',
                                        'elevator','painting','general','other')),
    priority        VARCHAR(10) NOT NULL DEFAULT 'medium'
                    CHECK (priority IN ('low','medium','high','urgent','emergency')),
    status          VARCHAR(20) NOT NULL DEFAULT 'submitted'
                    CHECK (status IN ('submitted','assigned','in_progress','on_hold',
                                      'resolved','closed','rejected')),
    building        VARCHAR(100) NOT NULL,
    floor_number    VARCHAR(10) DEFAULT NULL,
    room_number     VARCHAR(100) DEFAULT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at     TIMESTAMP DEFAULT NULL
);

-- 4. REPORT PHOTOS

CREATE TABLE IF NOT EXISTS report_photos (
    id              SERIAL PRIMARY KEY,
    report_id       INT NOT NULL REFERENCES reports(id) ON DELETE CASCADE,
    url             TEXT NOT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- 5. REPORT COMMENTS

CREATE TABLE IF NOT EXISTS report_comments (
    id              SERIAL PRIMARY KEY,
    report_id       INT NOT NULL REFERENCES reports(id) ON DELETE CASCADE,
    user_id         INT NOT NULL REFERENCES users(id),
    message         TEXT NOT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 6. MAINTENANCE TASKS

CREATE TABLE IF NOT EXISTS tasks (
    id              SERIAL PRIMARY KEY,
    report_id       INT NOT NULL REFERENCES reports(id),
    assigned_to     INT DEFAULT NULL REFERENCES users(id),
    assigned_by     INT DEFAULT NULL REFERENCES users(id),
    status          VARCHAR(20) NOT NULL DEFAULT 'pending'
                    CHECK (status IN ('pending','in_progress','on_hold','resolved','cancelled')),
    priority        VARCHAR(10) NOT NULL DEFAULT 'medium'
                    CHECK (priority IN ('low','medium','high','urgent','emergency')),
    notes           TEXT DEFAULT NULL,
    estimated_hours DECIMAL(5,1) DEFAULT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at    TIMESTAMP DEFAULT NULL
);


-- 7. TASK ACTIVITY LOG (Audit Trail)

CREATE TABLE IF NOT EXISTS task_activity_log (
    id              SERIAL PRIMARY KEY,
    task_id         INT NOT NULL REFERENCES tasks(id) ON DELETE CASCADE,
    user_id         INT NOT NULL REFERENCES users(id),
    action          VARCHAR(50) NOT NULL,     -- 'status_change', 'reassigned', 'comment', etc.
    old_value       VARCHAR(100) DEFAULT NULL,
    new_value       VARCHAR(100) DEFAULT NULL,
    comment         TEXT DEFAULT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- 8. CHANGE REQUESTS (Technician → Manager)

CREATE TABLE IF NOT EXISTS change_requests (
    id              SERIAL PRIMARY KEY,
    task_id         INT DEFAULT NULL REFERENCES tasks(id) ON DELETE SET NULL,
    requested_by    INT NOT NULL REFERENCES users(id),
    type            VARCHAR(20) NOT NULL
                    CHECK (type IN ('parts','reassign','extension','resources','clarification','other')),
    description     TEXT NOT NULL,
    status          VARCHAR(20) NOT NULL DEFAULT 'pending'
                    CHECK (status IN ('pending','approved','rejected','noted')),
    manager_note    TEXT DEFAULT NULL,
    reviewed_by     INT DEFAULT NULL REFERENCES users(id),
    reviewed_at     TIMESTAMP DEFAULT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- 9. LOST & FOUND ITEMS

CREATE TABLE IF NOT EXISTS lf_items (
    id                 SERIAL PRIMARY KEY,
    submitted_by       INT NOT NULL REFERENCES users(id),
    item_type          VARCHAR(10) NOT NULL DEFAULT 'found'
                       CHECK (item_type IN ('lost','found')),
    source             VARCHAR(20) NOT NULL DEFAULT 'report'
                       CHECK (source IN ('report','inventory')),
    title              VARCHAR(200) NOT NULL,
    description        TEXT NOT NULL,
    category           VARCHAR(30) NOT NULL
                       CHECK (category IN ('electronics','clothing','documents','keys',
                                           'bags','accessories','books','phone','wallet',
                                           'id_card','bag','laptop','clothes','other')),
    color              VARCHAR(60) DEFAULT NULL,
    building           VARCHAR(100) NOT NULL,
    floor_number       VARCHAR(10) DEFAULT NULL,
    room_number        VARCHAR(20) DEFAULT NULL,
    event_date         DATE DEFAULT NULL,
    handed_to_security BOOLEAN NOT NULL DEFAULT FALSE,
    status             VARCHAR(20) NOT NULL DEFAULT 'pending'
                       CHECK (status IN ('pending','approved','rejected','claimed','handed_over','expired')),
    moderated_by       INT DEFAULT NULL REFERENCES users(id),
    moderated_at       TIMESTAMP DEFAULT NULL,
    created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- 10. L&F ITEM PHOTOS

CREATE TABLE IF NOT EXISTS lf_item_photos (
    id              SERIAL PRIMARY KEY,
    item_id         INT NOT NULL REFERENCES lf_items(id) ON DELETE CASCADE,
    url             TEXT NOT NULL
);


-- 11. L&F CLAIMS

CREATE TABLE IF NOT EXISTS lf_claims (
    id                SERIAL PRIMARY KEY,
    item_id           INT NOT NULL REFERENCES lf_items(id),
    claimant_id       INT NOT NULL REFERENCES users(id),
    student_id_number VARCHAR(20) DEFAULT NULL,
    lost_location     VARCHAR(200) DEFAULT NULL,
    proof             TEXT NOT NULL,
    answer_one        TEXT DEFAULT NULL,
    answer_two        TEXT DEFAULT NULL,
    status            VARCHAR(20) NOT NULL DEFAULT 'pending'
                      CHECK (status IN ('pending','approved','rejected','collected')),
    pickup_code       VARCHAR(10) DEFAULT NULL,
    code_expires_at   TIMESTAMP DEFAULT NULL,
    reviewed_by       INT DEFAULT NULL REFERENCES users(id),
    reviewed_at       TIMESTAMP DEFAULT NULL,
    collected_by      INT DEFAULT NULL REFERENCES users(id),
    collected_at      TIMESTAMP DEFAULT NULL,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- 12. NOTIFICATIONS

CREATE TABLE IF NOT EXISTS notifications (
    id              SERIAL PRIMARY KEY,
    user_id         INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    title           VARCHAR(200) NOT NULL,
    message         TEXT NOT NULL,
    type            VARCHAR(50) NOT NULL,   -- 'report_update', 'task_assigned', 'claim_approved', etc.
    is_read         BOOLEAN DEFAULT FALSE,
    link            VARCHAR(300) DEFAULT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- 13. CAMPUS BUILDINGS (for map)

CREATE TABLE IF NOT EXISTS buildings (
    id              SERIAL PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    code            VARCHAR(10) NOT NULL UNIQUE,
    type            VARCHAR(20) NOT NULL
                    CHECK (type IN ('academic','admin','service','sports','parking','gate')),
    lat             DECIMAL(10,7) NOT NULL,
    lng             DECIMAL(10,7) NOT NULL,
    description     TEXT DEFAULT NULL,
    floor_count     INT DEFAULT 1
);

-- 13a. NORMALIZED CAMPUS MAP LOCATIONS (separate from geographic lat/lng)
CREATE TABLE IF NOT EXISTS campus_map_locations (
    id              VARCHAR(100) PRIMARY KEY,
    building_id     INT NULL CONSTRAINT campus_map_locations_building_id_fkey REFERENCES buildings(id) ON DELETE SET NULL,
    name            VARCHAR(150) NOT NULL,
    category        VARCHAR(30) NOT NULL CONSTRAINT campus_map_locations_category_check CHECK (category IN ('building','restaurant','supermarket','facility','entrance')),
    description     TEXT NOT NULL DEFAULT '',
    image_data      TEXT NOT NULL DEFAULT '',
    x               NUMERIC(7,6) NULL CONSTRAINT campus_map_locations_x_check CHECK (x IS NULL OR (x >= 0 AND x <= 1)),
    y               NUMERIC(7,6) NULL CONSTRAINT campus_map_locations_y_check CHECK (y IS NULL OR (y >= 0 AND y <= 1)),
    placed          BOOLEAN NOT NULL DEFAULT FALSE,
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT campus_map_locations_placement_check CHECK ((placed AND x IS NOT NULL AND y IS NOT NULL) OR (NOT placed AND x IS NULL AND y IS NULL))
);

-- 13b. EMERGENCY EXIT / AMBULANCE LOCATIONS
CREATE TABLE IF NOT EXISTS emergency_exits (
    id              VARCHAR(100) PRIMARY KEY,
    name            VARCHAR(150) NOT NULL,
    label           VARCHAR(150) NOT NULL DEFAULT 'Emergency Exit',
    zone            VARCHAR(150) NOT NULL DEFAULT 'Campus Perimeter',
    description     TEXT NOT NULL DEFAULT '',
    image_data      TEXT NOT NULL DEFAULT '',
    status          VARCHAR(20) NOT NULL DEFAULT 'operational' CONSTRAINT emergency_exits_status_check CHECK (status IN ('operational','standby')),
    category        VARCHAR(20) NOT NULL DEFAULT 'exit' CONSTRAINT emergency_exits_category_check CHECK (category IN ('exit','ambulance')),
    x               NUMERIC(7,6) NULL CONSTRAINT emergency_exits_x_check CHECK (x IS NULL OR (x >= 0 AND x <= 1)),
    y               NUMERIC(7,6) NULL CONSTRAINT emergency_exits_y_check CHECK (y IS NULL OR (y >= 0 AND y <= 1)),
    placed          BOOLEAN NOT NULL DEFAULT FALSE,
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT emergency_exits_placement_check CHECK ((placed AND x IS NOT NULL AND y IS NOT NULL) OR (NOT placed AND x IS NULL AND y IS NULL))
);


-- 14. EMERGENCY CONTACTS

CREATE TABLE IF NOT EXISTS emergency_contacts (
    id              SERIAL PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    role            VARCHAR(100) NOT NULL,
    phone           VARCHAR(30) NOT NULL,
    building_id     INT DEFAULT NULL REFERENCES buildings(id),
    is_active       BOOLEAN DEFAULT TRUE
);

-- 15. MENUS (SELF-REFERENCING DYNAMIC NAVIGATION)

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


-- INDEXES (for performance)

CREATE INDEX IF NOT EXISTS idx_reports_student    ON reports(student_id);
CREATE INDEX IF NOT EXISTS idx_reports_status     ON reports(status);
CREATE INDEX IF NOT EXISTS idx_reports_created    ON reports(created_at DESC);
CREATE INDEX IF NOT EXISTS idx_tasks_assignee     ON tasks(assigned_to);
CREATE INDEX IF NOT EXISTS idx_tasks_status       ON tasks(status);
CREATE INDEX IF NOT EXISTS idx_lf_items_status    ON lf_items(status);
CREATE INDEX IF NOT EXISTS idx_lf_claims_item     ON lf_claims(item_id);
CREATE INDEX IF NOT EXISTS idx_notifications_user ON notifications(user_id, is_read);
CREATE INDEX IF NOT EXISTS idx_remember_user      ON remember_tokens(user_id);
CREATE INDEX IF NOT EXISTS idx_campus_map_locations_category ON campus_map_locations(category);
CREATE INDEX IF NOT EXISTS idx_emergency_exits_status ON emergency_exits(status);
CREATE INDEX IF NOT EXISTS idx_menus_role_parent  ON menus(role_key, parent_id, sort_order);
CREATE UNIQUE INDEX IF NOT EXISTS idx_users_student_id_unique ON users(student_id) WHERE student_id IS NOT NULL;
