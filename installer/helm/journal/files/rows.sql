-- In the database connected to: only the migrator changes tables, and the runtime role uses the rows of every table
-- the migrator made or makes.

REVOKE CREATE ON SCHEMA public FROM PUBLIC;
GRANT USAGE ON SCHEMA public TO journal;
GRANT SELECT, INSERT, UPDATE, DELETE, TRUNCATE ON ALL TABLES IN SCHEMA public TO journal;
GRANT USAGE, SELECT, UPDATE ON ALL SEQUENCES IN SCHEMA public TO journal;
GRANT EXECUTE ON ALL FUNCTIONS IN SCHEMA public TO journal;
ALTER DEFAULT PRIVILEGES FOR ROLE journal_migrate IN SCHEMA public
    GRANT SELECT, INSERT, UPDATE, DELETE, TRUNCATE ON TABLES TO journal;
ALTER DEFAULT PRIVILEGES FOR ROLE journal_migrate IN SCHEMA public GRANT USAGE, SELECT, UPDATE ON SEQUENCES TO journal;
ALTER DEFAULT PRIVILEGES FOR ROLE journal_migrate IN SCHEMA public GRANT EXECUTE ON FUNCTIONS TO journal;
