BEGIN;

CREATE TABLE IF NOT EXISTS campusone_sessions (
    session_id      VARCHAR(128) PRIMARY KEY,
    payload         TEXT NOT NULL,
    last_activity   BIGINT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_campusone_sessions_last_activity
    ON campusone_sessions (last_activity);

COMMIT;
