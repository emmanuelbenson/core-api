-- DEV ONLY. Run AFTER database/sql DDL:  PGOPTIONS="-c alta.login_password=..." psql -f this.sql
-- One login user per pool, member of exactly one group role. Timeouts per DB design doc s5.
DO $$
DECLARE r record;
BEGIN
  FOR r IN SELECT * FROM (VALUES
    ('al_public_app', 'al_public', '5s', '3s', '10s'),
    ('al_vendor_app', 'al_vendor', '10s', '3s', '10s'),
    ('al_admin_app',  'al_admin',  '30s', '5s', '30s'),
    ('al_system_app', 'al_system', '60s', '10s', '60s')
  ) AS t(u, grp, stmt, lck, idle)
  LOOP
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = r.u) THEN
      EXECUTE format('CREATE ROLE %I LOGIN PASSWORD %L IN ROLE %I', r.u, current_setting('alta.login_password'), r.grp);
    END IF;
    EXECUTE format('ALTER ROLE %I SET statement_timeout = %L', r.u, r.stmt);
    EXECUTE format('ALTER ROLE %I SET lock_timeout = %L', r.u, r.lck);
    EXECUTE format('ALTER ROLE %I SET idle_in_transaction_session_timeout = %L', r.u, r.idle);
  END LOOP;
END $$;
