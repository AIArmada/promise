# Existing database upgrade after PR #14

Fresh installations need no reconciliation. Existing staging or production databases may have applied the retired host migration `2026_10_19_054344_create_permission_tables` and the September 2026 base migrations. Do not run `migrate:fresh`, `migrate:reset`, or rollback batches against retained data. The live migration history must be checked in each target database; CI uses an empty PostgreSQL database.

## Preflight (before running migrations)

Take and verify a restorable database backup. Stop queue workers and application writes during the migration window. Install the locked dependencies, clear configuration cache, and confirm the database/schema and permission configuration (the default five table names, UUID primary/pivot keys, teams disabled). Use the same connection and search path as Artisan.

```sql
SELECT current_database(), current_schema(), current_setting('TimeZone');
SELECT migration, batch
FROM migrations
WHERE migration LIKE '2026_09_%'
   OR migration IN (
       '2026_10_19_054344_create_permission_tables',
       '2000_02_01_000002_create_authz_permission_tables',
       '2026_10_19_054344_enforce_permission_pivot_foreign_keys'
   )
ORDER BY batch, migration;

SELECT table_name, column_name, data_type, is_nullable
FROM information_schema.columns
WHERE table_schema = current_schema()
  AND table_name IN ('permissions', 'roles', 'model_has_permissions', 'model_has_roles', 'role_has_permissions')
ORDER BY table_name, ordinal_position;

SELECT tablename, indexname, indexdef
FROM pg_indexes
WHERE schemaname = current_schema()
  AND tablename IN ('permissions', 'roles', 'model_has_permissions', 'model_has_roles', 'role_has_permissions',
                    'records', 'obligations', 'reminders', 'notifications', 'repayment_plans')
ORDER BY tablename, indexname;

SELECT conrelid::regclass AS table_name, conname, pg_get_constraintdef(oid) AS definition
FROM pg_constraint
WHERE connamespace = current_schema()::regnamespace
  AND conrelid IN (to_regclass('model_has_permissions'), to_regclass('model_has_roles'), to_regclass('role_has_permissions'))
ORDER BY table_name, conname;

SELECT budget_period_id, count(*) AS active_plans
FROM repayment_plans
WHERE status = 'active'
GROUP BY budget_period_id
HAVING count(*) > 1;
```

If duplicate active plans exist, stop. Have the ledger owner determine the correct active plan; do not silently delete or supersede plans. Check that the September base migrations and their expected tables are present. The new forward migration adds all six indexes idempotently; if an index with the same name has an incorrect definition or is invalid, investigate and correct it before migration. Existing prefix indexes are not removed automatically.

## Reconcile Authz migration ownership

If the vendor migration is already recorded and the schema is correct, no history change is needed. If neither migration is recorded and none of the five permission tables exists, let the vendor migration create them. Otherwise, reconcile only the known old host migration after checking the actual schema against `vendor/aiarmada/authz/database/migrations/2000_02_01_000002_create_authz_permission_tables.php`.

The old host migration used timestamps without time zone; the vendor uses timestamps with time zone. Before treating the schemas as equivalent, confirm how the old timestamps were written. If they were UTC, the following converts their representation without changing the intended instant. Substitute the verified original timezone if it was different. Do not guess or run this against already-converted columns.

```sql
BEGIN;
ALTER TABLE roles
    ALTER COLUMN created_at TYPE timestamptz USING created_at AT TIME ZONE 'UTC',
    ALTER COLUMN updated_at TYPE timestamptz USING updated_at AT TIME ZONE 'UTC';
ALTER TABLE permissions
    ALTER COLUMN created_at TYPE timestamptz USING created_at AT TIME ZONE 'UTC',
    ALTER COLUMN updated_at TYPE timestamptz USING updated_at AT TIME ZONE 'UTC';
COMMIT;
```

After verifying the matching non-team UUID schema, constraints and timestamps, run the following transaction **only if the old migration is recorded exactly once and the vendor migration is not recorded**. It preserves the original migration batch and data, changes only the migration identifier, and refuses partial or ambiguous state.

```sql
BEGIN;
LOCK TABLE migrations IN SHARE ROW EXCLUSIVE MODE;
DO $$
BEGIN
    IF (SELECT count(*) FROM migrations WHERE migration = '2026_10_19_054344_create_permission_tables') <> 1
       OR EXISTS (SELECT 1 FROM migrations WHERE migration = '2000_02_01_000002_create_authz_permission_tables')
       OR to_regclass('permissions') IS NULL OR to_regclass('roles') IS NULL
       OR to_regclass('model_has_permissions') IS NULL OR to_regclass('model_has_roles') IS NULL
       OR to_regclass('role_has_permissions') IS NULL THEN
        RAISE EXCEPTION 'Unexpected permission schema or migration history; stop and inspect';
    END IF;
    UPDATE migrations
    SET migration = '2000_02_01_000002_create_authz_permission_tables'
    WHERE migration = '2026_10_19_054344_create_permission_tables';
END $$;
COMMIT;
```

Do not mark a migration as applied if its actual tables or required constraints are missing or incompatible. If both names are recorded, neither is recorded despite existing tables, or teams were enabled, stop for a schema-specific review.

## Apply and verify

Run `php artisan config:clear`, then `php artisan migrate:status` and confirm the vendor permission migration is marked as applied. Run `php artisan migrate --force` during the maintenance window. The host FK migration preserves matching existing cascading constraints and adds missing ones; a conflicting constraint causes migration failure. The six indexes are forward-only to avoid dropping indexes that predate this repair. The partial unique index rejects duplicate active plans rather than mutating data.

Rerun the preflight index and constraint queries, confirm the new migrations appear as applied, and smoke-test login, staff role administration, record listings, reminders and repayment-plan generation. Clear permission cache with `php artisan permission:cache-reset`, then reload the application and workers. Roll back application code using the established deployment procedure if needed; use the verified database backup for schema reversal, not migration batch rollback. No data backfill or legacy runtime adapter is required.
