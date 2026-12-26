-- Gives the journal three roles of its own on a fresh or existing server, run as the bootstrap superuser, as often as
-- needed: journal_migrate owns the databases and changes their tables, journal reads and writes their rows only, and
-- journal_hooks is for the program that answers hooks (rust/hooks), which gets its few rights with the migrations.
-- Variables: migrate_password, runtime_password and app_key.

SELECT 'CREATE ROLE journal_migrate LOGIN' WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'journal_migrate')\gexec
SELECT 'CREATE ROLE journal LOGIN' WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'journal')\gexec
SELECT 'CREATE ROLE journal_hooks LOGIN' WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'journal_hooks')\gexec
ALTER ROLE journal_migrate NOSUPERUSER NOCREATEDB NOCREATEROLE PASSWORD :'migrate_password';
ALTER ROLE journal NOSUPERUSER NOCREATEDB NOCREATEROLE PASSWORD :'runtime_password';
-- The program makes the same password from the key of the journal (rust/hooks/src/databases.rs).
SELECT encode(sha256(convert_to('hooks-database:' || :'app_key', 'UTF8')), 'hex') AS hooks_password \gset
ALTER ROLE journal_hooks NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION PASSWORD :'hooks_password';

SELECT 'CREATE DATABASE journal OWNER journal_migrate' WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'journal')\gexec
SELECT 'CREATE DATABASE journal_shell OWNER journal_migrate' WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'journal_shell')\gexec
GRANT CONNECT ON DATABASE postgres TO journal_migrate;
GRANT CONNECT ON DATABASE journal, journal_shell TO journal;

\connect journal
\ir rows.sql
\connect journal_shell
\ir rows.sql
