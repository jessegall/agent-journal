<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the title of each shared copy and gives the viewer its one read of the approved ones, beside the read it has.
 */
return new #[RunsBesideOldVersion('A copy of the old version has no title, and only the new viewer calls the reads.')] class extends Migration
{
    public function up(): void
    {
        Schema::table('shared_copies', static function (Blueprint $table): void {
            $table->text('title')->nullable();
        });

        DB::unprepared(<<<'SQL'
            DO $roles$
            DECLARE
                me record;
                wanted text;
                refusal constant text :=
                    'The viewer''s roles are not there for this migrator: run installer/helm/journal/files/provision.sql first.';
            BEGIN
                SELECT rolsuper, rolcreaterole INTO me FROM pg_roles WHERE rolname = current_user;

                FOREACH wanted IN ARRAY ARRAY['artifact_viewer_owner', 'artifact_viewer'] LOOP
                    CONTINUE WHEN EXISTS (SELECT FROM pg_roles WHERE rolname = wanted);

                    IF NOT (me.rolsuper OR me.rolcreaterole) THEN
                        RAISE EXCEPTION '%', refusal;
                    END IF;

                    BEGIN
                        IF wanted = 'artifact_viewer' THEN
                            CREATE ROLE artifact_viewer LOGIN CONNECTION LIMIT 4;
                        ELSE
                            CREATE ROLE artifact_viewer_owner NOLOGIN;

                            IF NOT me.rolsuper THEN
                                GRANT artifact_viewer_owner TO CURRENT_USER WITH INHERIT TRUE, SET TRUE;
                            END IF;
                        END IF;
                    EXCEPTION WHEN duplicate_object OR unique_violation THEN
                        NULL;
                    END;
                END LOOP;

                IF NOT pg_has_role(current_user, 'artifact_viewer_owner', 'SET') THEN
                    RAISE EXCEPTION '%', refusal;
                END IF;
            END
            $roles$;

            CREATE SCHEMA IF NOT EXISTS artifact_viewer;
            REVOKE ALL ON SCHEMA artifact_viewer FROM PUBLIC;
            GRANT USAGE ON SCHEMA artifact_viewer TO artifact_viewer;
            GRANT USAGE, CREATE ON SCHEMA artifact_viewer TO artifact_viewer_owner;
            GRANT USAGE ON SCHEMA public TO artifact_viewer_owner;
            GRANT SELECT (record_type, record_id, copy_id, key_digest, password_digest, generation, ended_at,
                          never_ends, expires_at) ON public.shared_links TO artifact_viewer_owner;
            GRANT SELECT (id, record_type, record_id, title, origin, door, safety_number, bytes, digest, approved_at)
                ON public.shared_copies TO artifact_viewer_owner;
            GRANT SELECT (id, leased_until, origin, door, types, viewer_build, oldest_safe_copy)
                ON public.shared_link_lease TO artifact_viewer_owner;

            CREATE OR REPLACE FUNCTION artifact_viewer.read_copy(
                link_digest text, verified_origin text, verified_door text, screen_position integer,
                bound_release text, bound_generation bigint, compatible_build text, given_password text
            ) RETURNS TABLE (
                release_id text, generation bigint, length bigint, digest text, display text
            )
            LANGUAGE sql STABLE SECURITY DEFINER
            SET search_path = pg_catalog, pg_temp
            AS $viewer$
                SELECT c.id::text, l.generation, c.bytes, c.digest::text,
                    CASE WHEN bound_release IS NULL THEN jsonb_build_object(
                        'title', coalesce(c.title, ''), 'kind', 'reader', 'expiresAt', l.expires_at,
                        'screens', jsonb_build_array(jsonb_build_object('position', 1, 'caption', coalesce(c.title, '')))
                    )::text END
                FROM public.shared_links AS l
                JOIN public.shared_copies AS c
                    ON c.id = l.copy_id AND c.record_type = l.record_type AND c.record_id = l.record_id
                JOIN public.shared_link_lease AS lease ON lease.id = 'journal'
                WHERE l.key_digest = link_digest::character(64)
                    AND length(link_digest) = 64
                    AND screen_position = 1
                    AND l.ended_at IS NULL AND (l.never_ends OR l.expires_at > statement_timestamp())
                    AND (bound_release IS NOT NULL
                         OR l.password_digest IS NOT DISTINCT FROM given_password::character(64))
                    AND c.approved_at IS NOT NULL AND c.origin = verified_origin AND c.door = verified_door
                    AND lease.origin = c.origin AND lease.door = c.door
                    AND lease.types @> jsonb_build_array(l.record_type)
                    AND c.safety_number >= lease.oldest_safe_copy AND lease.viewer_build = compatible_build
                    AND lease.leased_until > statement_timestamp()
                    AND ((bound_release IS NULL AND bound_generation IS NULL)
                         OR (c.id::text = bound_release AND l.generation = bound_generation));
            $viewer$;

            CREATE OR REPLACE FUNCTION artifact_viewer.asks_copy_password(
                link_digest text, verified_origin text, verified_door text, compatible_build text
            ) RETURNS boolean
            LANGUAGE sql STABLE SECURITY DEFINER
            SET search_path = pg_catalog, pg_temp
            AS $viewer$
                SELECT EXISTS (
                    SELECT FROM public.shared_links AS l
                    JOIN public.shared_copies AS c
                        ON c.id = l.copy_id AND c.record_type = l.record_type AND c.record_id = l.record_id
                    JOIN public.shared_link_lease AS lease ON lease.id = 'journal'
                    WHERE l.key_digest = link_digest::character(64)
                        AND length(link_digest) = 64
                        AND l.password_digest IS NOT NULL AND l.ended_at IS NULL
                        AND (l.never_ends OR l.expires_at > statement_timestamp())
                        AND c.approved_at IS NOT NULL AND c.origin = verified_origin AND c.door = verified_door
                        AND lease.origin = c.origin AND lease.door = c.door
                        AND lease.types @> jsonb_build_array(l.record_type)
                        AND c.safety_number >= lease.oldest_safe_copy AND lease.viewer_build = compatible_build
                        AND lease.leased_until > statement_timestamp()
                );
            $viewer$;

            ALTER FUNCTION artifact_viewer.read_copy(text, text, text, integer, text, bigint, text, text)
                OWNER TO artifact_viewer_owner;
            ALTER FUNCTION artifact_viewer.asks_copy_password(text, text, text, text)
                OWNER TO artifact_viewer_owner;
            REVOKE CREATE ON SCHEMA artifact_viewer FROM artifact_viewer_owner;
            REVOKE ALL ON FUNCTION artifact_viewer.read_copy(text, text, text, integer, text, bigint, text, text)
                FROM PUBLIC;
            REVOKE ALL ON FUNCTION artifact_viewer.asks_copy_password(text, text, text, text) FROM PUBLIC;
            GRANT EXECUTE ON FUNCTION artifact_viewer.read_copy(text, text, text, integer, text, bigint, text, text)
                TO artifact_viewer;
            GRANT EXECUTE ON FUNCTION artifact_viewer.asks_copy_password(text, text, text, text) TO artifact_viewer;
            SQL);
    }
};
