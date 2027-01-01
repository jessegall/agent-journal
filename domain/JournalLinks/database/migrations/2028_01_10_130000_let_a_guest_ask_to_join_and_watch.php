<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What a guest asks the journal to do, and the functions by which the guest program joins, watches and leaves.
 */
return new #[RunsBesideOldVersion('A new table and functions that only the new version reads.')] class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_guest_links', static function (Blueprint $table): void {
            $table->char('tab', 43)->nullable();
            $table->timestampTz('seen_at')->nullable();
            $table->string('agent_name')->nullable();
            $table->boolean('is_working')->default(false);
        });

        Schema::create('journal_guest_requests', static function (Blueprint $table): void {
            $table->string('id', 36)->primary();
            $table->foreignUlid('link_id')->constrained('journal_guest_links')->cascadeOnDelete();
            $table->string('type', 8);
            $table->char('session_digest', 64);
            $table->string('state', 8)->default('waiting');
            $table->timestampsTz();

            $table->unique(['link_id', 'type', 'session_digest']);
            $table->index(['state', 'created_at']);
        });

        DB::unprepared(<<<'SQL'
            GRANT CREATE ON SCHEMA guest_chat TO guest_chat_owner;
            GRANT SELECT (id, handle, invite_digest, session_digest, role, minutes, host, door, join_by, joined_at,
                    ends_at, ended_at, generation, tab, seen_at, agent_name, is_working),
                UPDATE (tab, seen_at, ended_at, updated_at)
                ON public.journal_guest_links TO guest_chat_owner;
            GRANT SELECT, INSERT, UPDATE (state, updated_at) ON public.journal_guest_requests TO guest_chat_owner;

            CREATE OR REPLACE FUNCTION guest_chat.lease_stands(link_host text, link_door text, compatible_build text)
            RETURNS boolean LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp
            AS $guest$
                SELECT EXISTS (SELECT FROM public.journal_guest_lease
                    WHERE id = 'journal' AND host = link_host AND door = link_door
                        AND viewer_build = compatible_build AND leased_until > statement_timestamp());
            $guest$;

            CREATE OR REPLACE FUNCTION guest_chat.prepare(
                link_handle text, invite text, verified_origin text, verified_door text, compatible_build text
            ) RETURNS TABLE (role text, minutes integer, paused boolean)
            LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp
            AS $guest$
                SELECT link.role::text, link.minutes,
                    NOT guest_chat.lease_stands(link.host, link.door, compatible_build)
                FROM public.journal_guest_links AS link
                WHERE link.handle = link_handle::character(43) AND length(link_handle) = 43
                    AND link.invite_digest = invite::character(64) AND length(invite) = 64
                    AND link.joined_at IS NULL AND link.ended_at IS NULL AND link.join_by > statement_timestamp()
                    AND 'https://' || link.host = verified_origin AND link.door = verified_door;
            $guest$;

            CREATE OR REPLACE FUNCTION guest_chat.join(
                link_handle text, invite text, session text, asked_role text, asked_minutes integer,
                verified_origin text, verified_door text, compatible_build text
            ) RETURNS text
            LANGUAGE plpgsql VOLATILE SECURITY DEFINER SET search_path = pg_catalog, pg_temp
            AS $guest$
            DECLARE
                found_id character(26);
                asked text;
            BEGIN
                IF length(link_handle) <> 43 OR length(session) <> 64 OR length(invite) <> 64 THEN
                    RETURN NULL;
                END IF;

                -- A join sent again after a lost answer is the one that was sent.
                SELECT request.id INTO asked
                FROM public.journal_guest_requests AS request
                JOIN public.journal_guest_links AS link ON link.id = request.link_id
                WHERE link.handle = link_handle::character(43) AND request.type = 'join'
                    AND request.session_digest = session::character(64);
                IF asked IS NOT NULL THEN
                    RETURN asked;
                END IF;

                SELECT link.id INTO found_id
                FROM public.journal_guest_links AS link
                WHERE link.handle = link_handle::character(43) AND link.invite_digest = invite::character(64)
                    AND link.role = asked_role AND link.minutes = asked_minutes
                    AND link.joined_at IS NULL AND link.ended_at IS NULL AND link.join_by > statement_timestamp()
                    AND 'https://' || link.host = verified_origin AND link.door = verified_door
                    AND guest_chat.lease_stands(link.host, link.door, compatible_build);

                IF found_id IS NULL OR (SELECT count(*) FROM public.journal_guest_requests AS request
                        WHERE request.link_id = found_id AND request.state = 'waiting') >= 5 THEN
                    RETURN NULL;
                END IF;

                asked := gen_random_uuid()::text;
                INSERT INTO public.journal_guest_requests (id, link_id, type, session_digest, created_at, updated_at)
                    VALUES (asked, found_id, 'join', session, statement_timestamp(), statement_timestamp());
                RETURN asked;
            END
            $guest$;

            CREATE OR REPLACE FUNCTION guest_chat.outcome(asked text, session text)
            RETURNS TABLE (state text, seconds bigint, ends text)
            LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp
            AS $guest$
                SELECT request.state::text,
                    greatest(0, extract(epoch FROM link.ends_at - statement_timestamp()))::bigint,
                    to_char(link.ends_at AT TIME ZONE 'UTC', 'YYYY-MM-DD"T"HH24:MI:SS"Z"')
                FROM public.journal_guest_requests AS request
                JOIN public.journal_guest_links AS link ON link.id = request.link_id
                WHERE request.id = asked AND request.session_digest = session::character(64);
            $guest$;

            CREATE OR REPLACE FUNCTION guest_chat.leave(
                link_handle text, session text, verified_origin text, verified_door text, compatible_build text
            ) RETURNS boolean
            LANGUAGE plpgsql VOLATILE SECURITY DEFINER SET search_path = pg_catalog, pg_temp
            AS $guest$
            DECLARE
                found record;
                asked text;
            BEGIN
                SELECT link.id, link.ended_at INTO found
                FROM public.journal_guest_links AS link
                WHERE link.handle = link_handle::character(43) AND link.session_digest = session::character(64)
                    AND 'https://' || link.host = verified_origin AND link.door = verified_door;
                IF found.id IS NULL THEN
                    RETURN false;
                END IF;

                -- Access ends here and at once; the journal takes the guest out of the chat afterwards.
                IF found.ended_at IS NULL THEN
                    UPDATE public.journal_guest_links SET ended_at = statement_timestamp(), tab = NULL,
                        seen_at = NULL, updated_at = statement_timestamp() WHERE id = found.id;
                    asked := gen_random_uuid()::text;
                    INSERT INTO public.journal_guest_requests
                        (id, link_id, type, session_digest, created_at, updated_at)
                        VALUES (asked, found.id, 'leave', session, statement_timestamp(), statement_timestamp())
                        ON CONFLICT DO NOTHING;
                    PERFORM pg_notify('guest_chat', found.id::text);
                END IF;
                RETURN true;
            END
            $guest$;

            CREATE OR REPLACE FUNCTION guest_chat.presence(link character(26), session text) RETURNS void
            LANGUAGE sql VOLATILE SECURITY DEFINER SET search_path = pg_catalog, pg_temp
            AS $guest$
                INSERT INTO public.journal_guest_requests
                    (id, link_id, type, session_digest, created_at, updated_at)
                    VALUES (gen_random_uuid()::text, link, 'presence', session::character(64),
                        statement_timestamp(), statement_timestamp())
                    ON CONFLICT (link_id, type, session_digest)
                    DO UPDATE SET state = 'waiting', updated_at = statement_timestamp();
            $guest$;

            DROP FUNCTION IF EXISTS guest_chat.watch(text, text, text, text, text, text, boolean);

            CREATE OR REPLACE FUNCTION guest_chat.watch(
                link_handle text, session text, verified_origin text, verified_door text, compatible_build text,
                asking_tab text, claims boolean
            ) RETURNS TABLE (state text, visit text, view bigint, role text, ends text, joined text, seconds bigint,
                agent text, working boolean)
            LANGUAGE plpgsql VOLATILE SECURITY DEFINER SET search_path = pg_catalog, pg_temp
            AS $guest$
            DECLARE
                link record;
                told text;
            BEGIN
                SELECT found.id, found.ended_at, found.ends_at, found.host, found.door, found.tab, found.seen_at,
                    found.generation, found.role, found.agent_name, found.is_working, found.joined_at INTO link
                FROM public.journal_guest_links AS found
                WHERE found.handle = link_handle::character(43) AND found.session_digest = session::character(64);

                IF link.id IS NULL THEN
                    IF EXISTS (SELECT FROM public.journal_guest_requests AS request
                            JOIN public.journal_guest_links AS waiting ON waiting.id = request.link_id
                            WHERE waiting.handle = link_handle::character(43) AND request.state = 'waiting'
                                AND request.session_digest = session::character(64)) THEN
                        RETURN QUERY SELECT 'waiting', NULL::text, NULL::bigint, NULL::text, NULL::text, NULL::text,
                            NULL::bigint, NULL::text, NULL::boolean;
                    END IF;
                    RETURN;
                END IF;

                told := CASE
                    WHEN link.ended_at IS NOT NULL OR link.ends_at <= statement_timestamp()
                        OR 'https://' || link.host <> verified_origin OR link.door <> verified_door THEN 'ended'
                    WHEN NOT guest_chat.lease_stands(link.host, link.door, compatible_build) THEN 'paused'
                    WHEN NOT claims AND link.tab IS DISTINCT FROM asking_tab::character(43) THEN 'replaced'
                    ELSE 'open'
                END;

                IF told = 'open' THEN
                    UPDATE public.journal_guest_links SET tab = asking_tab, seen_at = statement_timestamp()
                        WHERE id = link.id;
                    IF link.seen_at IS NULL OR link.seen_at < statement_timestamp() - interval '45 seconds' THEN
                        PERFORM guest_chat.presence(link.id, session);
                    END IF;
                END IF;

                RETURN QUERY SELECT told, link.id::text, link.generation::bigint, link.role::text,
                    to_char(link.ends_at AT TIME ZONE 'UTC', 'YYYY-MM-DD"T"HH24:MI:SS"Z"'),
                    to_char(link.joined_at AT TIME ZONE 'UTC', 'YYYY-MM-DD"T"HH24:MI:SS"Z"'),
                    greatest(0, extract(epoch FROM link.ends_at - statement_timestamp()))::bigint,
                    link.agent_name::text, link.is_working;
            END
            $guest$;

            CREATE OR REPLACE FUNCTION guest_chat.away(link_handle text, session text, asking_tab text) RETURNS void
            LANGUAGE plpgsql VOLATILE SECURITY DEFINER SET search_path = pg_catalog, pg_temp
            AS $guest$
            DECLARE
                left_id character(26);
            BEGIN
                UPDATE public.journal_guest_links SET tab = NULL, seen_at = NULL
                    WHERE handle = link_handle::character(43) AND session_digest = session::character(64)
                        AND tab = asking_tab::character(43)
                    RETURNING id INTO left_id;
                IF left_id IS NOT NULL THEN
                    PERFORM guest_chat.presence(left_id, session);
                END IF;
            END
            $guest$;

            REVOKE CREATE ON SCHEMA guest_chat FROM guest_chat_owner;
            SQL);

        $this->ownAndGrant();
    }

    public function down(): void
    {
        foreach ($this->functions() as $function) {
            DB::unprepared("DROP FUNCTION guest_chat.{$function}");
        }

        Schema::dropIfExists('journal_guest_requests');
    }

    /**
     * The functions with their arguments, those the program calls first.
     *
     * @return list<string>
     */
    private function functions(): array
    {
        return [
            'prepare(text, text, text, text, text)',
            '"join"(text, text, text, text, integer, text, text, text)',
            'outcome(text, text)',
            'leave(text, text, text, text, text)',
            'watch(text, text, text, text, text, text, boolean)',
            'away(text, text, text)',
            'lease_stands(text, text, text)',
            'presence(character, text)',
        ];
    }

    private function ownAndGrant(): void
    {
        DB::unprepared('GRANT CREATE ON SCHEMA guest_chat TO guest_chat_owner');

        foreach ($this->functions() as $function) {
            DB::unprepared("ALTER FUNCTION guest_chat.{$function} OWNER TO guest_chat_owner");
            DB::unprepared("REVOKE ALL ON FUNCTION guest_chat.{$function} FROM PUBLIC");

            // Only another function of the owner notes that a guest came or went.
            if (! str_starts_with($function, 'presence(')) {
                DB::unprepared("GRANT EXECUTE ON FUNCTION guest_chat.{$function} TO guest_chat");
            }
        }

        DB::unprepared('REVOKE CREATE ON SCHEMA guest_chat FROM guest_chat_owner');
    }
};
