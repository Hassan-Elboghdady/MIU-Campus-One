-- Enforce unique Student IDs across active and inactive user rows (when non-null)
BEGIN;

CREATE UNIQUE INDEX IF NOT EXISTS idx_users_student_id_unique
    ON users (student_id)
    WHERE student_id IS NOT NULL;

COMMIT;
