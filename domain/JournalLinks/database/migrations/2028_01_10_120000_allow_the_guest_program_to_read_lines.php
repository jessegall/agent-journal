<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Gives the guest program the one read of the text that may leave: the lines of its own visit, from where it starts.
 */
return new #[RunsBesideOldVersion('A new schema that only the new version reads.')] class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            DO $roles$
            DECLARE
                me record;
                wanted text;
                refusal constant text :=
                    'The guest program''s roles are not there for this migrator: run installer/helm/journal/files/provision.sql first.';
            BEGIN
                SELECT rolsuper, rolcreaterole INTO me FROM pg_roles WHERE rolname = current_user;

                FOREACH wanted IN ARRAY ARRAY['guest_chat_owner', 'guest_chat'] LOOP
                    CONTINUE WHEN EXISTS (SELECT FROM pg_roles WHERE rolname = wanted);

                    IF NOT (me.rolsuper OR me.rolcreaterole) THEN
                        RAISE EXCEPTION '%', refusal;
                    END IF;

                    BEGIN
                        IF wanted = 'guest_chat' THEN
                            CREATE ROLE guest_chat LOGIN CONNECTION LIMIT 8;
                        ELSE
                            CREATE ROLE guest_chat_owner NOLOGIN;

                            IF NOT me.rolsuper THEN
                                GRANT guest_chat_owner TO CURRENT_USER WITH INHERIT TRUE, SET TRUE;
                            END IF;
                        END IF;
                    EXCEPTION WHEN duplicate_object OR unique_violation THEN
                        NULL;
                    END;
                END LOOP;

                IF NOT pg_has_role(current_user, 'guest_chat_owner', 'SET') THEN
                    RAISE EXCEPTION '%', refusal;
                END IF;
            END
            $roles$;

            CREATE SCHEMA IF NOT EXISTS guest_chat;
            REVOKE ALL ON SCHEMA guest_chat FROM PUBLIC;
            GRANT USAGE ON SCHEMA guest_chat TO guest_chat;
            GRANT USAGE, CREATE ON SCHEMA guest_chat TO guest_chat_owner;
            GRANT USAGE ON SCHEMA public TO guest_chat_owner;
            GRANT SELECT (inbox_id, handle, session_digest, after_number, host, door, joined_at, ends_at, ended_at)
                ON public.journal_guest_links TO guest_chat_owner;
            GRANT SELECT (inbox_id, number, original_number, name, body, sent_at)
                ON public.journal_guest_lines TO guest_chat_owner;
            GRANT SELECT (id, host, door, viewer_build, leased_until)
                ON public.journal_guest_lease TO guest_chat_owner;

            CREATE OR REPLACE FUNCTION guest_chat.lines(
                link_handle text, session text, verified_origin text, verified_door text, compatible_build text,
                before_number bigint
            ) RETURNS TABLE ("position" bigint, sent text, name text, body text)
            LANGUAGE sql STABLE SECURITY DEFINER
            SET search_path = pg_catalog, pg_temp
            AS $guest$
                SELECT newest.number::bigint,
                    to_char(newest.sent_at AT TIME ZONE 'UTC', 'YYYY-MM-DD"T"HH24:MI:SS"Z"'),
                    newest.name::text, newest.body
                FROM (
                    SELECT line.number, line.sent_at, line.name, line.body
                    FROM public.journal_guest_links AS link
                    JOIN public.journal_guest_lease AS lease ON lease.id = 'journal'
                    JOIN public.journal_guest_lines AS line ON line.inbox_id = link.inbox_id
                    WHERE link.handle = link_handle::character(43) AND length(link_handle) = 43
                        AND link.session_digest = session::character(64) AND length(session) = 64
                        AND link.joined_at IS NOT NULL AND link.ended_at IS NULL
                        AND link.ends_at > statement_timestamp()
                        AND 'https://' || link.host = verified_origin AND link.door = verified_door
                        AND lease.host = link.host AND lease.door = link.door
                        AND lease.viewer_build = compatible_build AND lease.leased_until > statement_timestamp()
                        AND line.number > link.after_number AND line.original_number > link.after_number
                        AND (before_number IS NULL OR line.number < before_number)
                    ORDER BY line.number DESC
                    LIMIT 30
                ) AS newest
                ORDER BY newest.number;
            $guest$;

            ALTER FUNCTION guest_chat.lines(text, text, text, text, text, bigint) OWNER TO guest_chat_owner;
            REVOKE CREATE ON SCHEMA guest_chat FROM guest_chat_owner;
            REVOKE ALL ON FUNCTION guest_chat.lines(text, text, text, text, text, bigint) FROM PUBLIC;
            GRANT EXECUTE ON FUNCTION guest_chat.lines(text, text, text, text, text, bigint) TO guest_chat;
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP FUNCTION guest_chat.lines(text, text, text, text, text, bigint);
            DROP SCHEMA guest_chat;
            REVOKE ALL ON public.journal_guest_links, public.journal_guest_lines, public.journal_guest_lease
                FROM guest_chat_owner;
            SQL);
    }
};
