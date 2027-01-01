-- Gives the journal three roles of its own on a fresh or existing server, run as the bootstrap superuser, as often as
-- needed: journal_migrate owns the databases and changes their tables, journal reads and writes their rows only, and
-- journal_hooks is for the program that answers hooks (rust/hooks), which gets its few rights with the migrations.
-- The viewer of shared artifacts logs in as artifact_viewer, and artifact_viewer_owner owns the one read it may call.
-- The guest program logs in as guest_chat, and guest_chat_owner owns the functions it may call.
-- Variables: migrate_password, runtime_password, app_key, viewer_password and guest_password.

SELECT 'CREATE ROLE journal_migrate LOGIN' WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'journal_migrate')\gexec
SELECT 'CREATE ROLE journal LOGIN' WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'journal')\gexec
SELECT 'CREATE ROLE journal_hooks LOGIN' WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'journal_hooks')\gexec
ALTER ROLE journal_migrate NOSUPERUSER NOCREATEDB NOCREATEROLE PASSWORD :'migrate_password';
ALTER ROLE journal NOSUPERUSER NOCREATEDB NOCREATEROLE PASSWORD :'runtime_password';
-- The program makes the same password from the key of the journal (rust/hooks/src/databases.rs).
SELECT encode(sha256(convert_to('hooks-database:' || :'app_key', 'UTF8')), 'hex') AS hooks_password \gset
ALTER ROLE journal_hooks NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION PASSWORD :'hooks_password';

SELECT 'CREATE ROLE artifact_viewer_owner NOLOGIN'
    WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'artifact_viewer_owner')\gexec
SELECT 'CREATE ROLE artifact_viewer LOGIN' WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'artifact_viewer')\gexec
ALTER ROLE artifact_viewer NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION CONNECTION LIMIT 4 PASSWORD :'viewer_password';
-- The migrator hands the read to its owner, which only a member of that role may.
GRANT artifact_viewer_owner TO journal_migrate;

SELECT 'CREATE ROLE guest_chat_owner NOLOGIN'
    WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'guest_chat_owner')\gexec
SELECT 'CREATE ROLE guest_chat LOGIN' WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'guest_chat')\gexec
ALTER ROLE guest_chat NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION CONNECTION LIMIT 8 PASSWORD :'guest_password';
GRANT guest_chat_owner TO journal_migrate;

SELECT 'CREATE DATABASE journal OWNER journal_migrate' WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'journal')\gexec
SELECT 'CREATE DATABASE journal_shell OWNER journal_migrate' WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'journal_shell')\gexec
GRANT CONNECT ON DATABASE postgres TO journal_migrate;
GRANT CONNECT ON DATABASE journal, journal_shell TO journal;

\connect journal
\ir rows.sql
\connect journal_shell
\ir rows.sql
