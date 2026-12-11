-- Sprint 5 map storage. Additive only; existing buildings and contacts remain intact.
-- Review and test on a separate Neon development branch before applying.
BEGIN;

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

CREATE INDEX IF NOT EXISTS idx_campus_map_locations_category ON campus_map_locations(category);
CREATE INDEX IF NOT EXISTS idx_emergency_exits_status ON emergency_exits(status);

COMMIT;
