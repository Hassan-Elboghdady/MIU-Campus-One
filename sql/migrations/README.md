# Sprint 5 maps migration

`20261211_sprint5_maps.sql` is an additive migration draft. It creates the two tables used for normalized campus-map records and separate emergency exits. It does not alter or seed existing `buildings` or `emergency_contacts` rows.

## Before applying

1. Confirm the target Neon project and branch with the team.
2. Inspect that branch's live tables, constraints, and indexes; compare them with `sql/schema.sql`.
3. Create a Neon development branch and test this migration there first.
4. Back up the existing branch and obtain explicit approval before applying it to shared Neon.
5. Use the admin map page once the migration is installed to import existing browser map records into an empty table. The import uses insert-only requests; matching IDs are not overwritten. Keep browser storage intact until the resulting records have been checked.

## Rollback

The migration creates only new tables and no sequences. If it must be rolled back after use, first export and verify both tables. Renaming a table does not rename its indexes, so rename the globally named indexes first, then rename the table. The check and foreign-key constraints remain attached to the backup tables and need no rename. These commands are a reviewed template, not an instruction to execute without approval:

```sql
BEGIN;
ALTER INDEX IF EXISTS public.campus_map_locations_pkey RENAME TO campus_map_locations_pkey_backup_20261211;
ALTER INDEX IF EXISTS public.idx_campus_map_locations_category RENAME TO idx_campus_map_locations_category_backup_20261211;
ALTER INDEX IF EXISTS public.emergency_exits_pkey RENAME TO emergency_exits_pkey_backup_20261211;
ALTER INDEX IF EXISTS public.idx_emergency_exits_status RENAME TO idx_emergency_exits_status_backup_20261211;
ALTER TABLE IF EXISTS public.campus_map_locations RENAME TO campus_map_locations_backup_20261211;
ALTER TABLE IF EXISTS public.emergency_exits RENAME TO emergency_exits_backup_20261211;
COMMIT;
```

The migration names its constraints explicitly: `campus_map_locations_pkey`, `campus_map_locations_building_id_fkey`, `campus_map_locations_category_check`, `campus_map_locations_x_check`, `campus_map_locations_y_check`, `campus_map_locations_placement_check`; and `emergency_exits_pkey`, `emergency_exits_status_check`, `emergency_exits_category_check`, `emergency_exits_x_check`, `emergency_exits_y_check`, `emergency_exits_placement_check`. Constraints remain attached to renamed tables, so they do not block creating fresh tables with those names. Drop backups only after explicit approval.

## Configuration

The ignored local config files accept these optional environment variables and retain their private local fallback values:

- Database: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`
- Mail: `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`

Do not place real credentials in this tracked document or commit local config files.

## Vercel shared sessions

Before setting `SESSION_DRIVER=pgsql` in Vercel, apply `20261218_vercel_sessions.sql` to the production database. Then configure `SESSION_DRIVER=pgsql` in the Vercel project's environment variables. Local development and Render continue using PHP's default file-based sessions unless this variable is explicitly set.
