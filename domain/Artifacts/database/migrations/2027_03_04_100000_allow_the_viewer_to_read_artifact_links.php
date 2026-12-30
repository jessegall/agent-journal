<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Provides the viewer with the current grant and approved display data for one position.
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
            GRANT SELECT (id) ON public.artifacts TO artifact_viewer_owner;
            GRANT SELECT (artifact_id, number) ON public.artifact_versions TO artifact_viewer_owner;
            GRANT SELECT (secret_digest, artifact_id, release_id, generation, ended_at, expires_at)
                ON public.artifact_links TO artifact_viewer_owner;
            GRANT SELECT (id, artifact_id, version, title, type, origin, door, writer_rules, private_rules,
                          state, manifest_hash)
                ON public.artifact_releases TO artifact_viewer_owner;
            GRANT SELECT (release_id, position, caption, width, height, length, digest)
                ON public.artifact_release_screens TO artifact_viewer_owner;
            GRANT SELECT (id, leased_until, origin, door, writer_rules, viewer_build)
                ON public.artifact_link_lease TO artifact_viewer_owner;

            CREATE OR REPLACE FUNCTION artifact_viewer.read_screen(
                link_digest text, verified_origin text, verified_door text, screen_position integer,
                bound_release text, bound_generation bigint, compatible_build text
            ) RETURNS TABLE (
                release_id text, generation bigint, length bigint, digest text, display text
            )
            LANGUAGE sql STABLE SECURITY DEFINER
            SET search_path = pg_catalog, pg_temp
            AS $viewer$
                SELECT r.id::text, l.generation, s.length, s.digest::text,
                    CASE WHEN bound_release IS NULL THEN jsonb_build_object(
                        'title', r.title, 'kind', r.type, 'expiresAt', l.expires_at,
                        'screens', (SELECT jsonb_agg(to_jsonb(screen) ORDER BY screen.position)
                                    FROM (SELECT position, caption, width, height
                                          FROM public.artifact_release_screens WHERE release_id = r.id
                                          ORDER BY position LIMIT 60) AS screen)
                    )::text END
                FROM public.artifact_links AS l
                JOIN public.artifact_releases AS r ON r.id = l.release_id AND r.artifact_id = l.artifact_id
                JOIN public.artifacts AS a ON a.id = r.artifact_id
                JOIN public.artifact_versions AS v ON v.artifact_id = a.id AND v.number = r.version
                JOIN public.artifact_release_screens AS s ON s.release_id = r.id AND s.position = screen_position
                JOIN public.artifact_link_lease AS lease ON lease.id = 'journal'
                WHERE l.secret_digest = link_digest::character(64)
                    AND length(link_digest) = 64
                    AND l.ended_at IS NULL AND l.expires_at > statement_timestamp()
                    AND r.origin = verified_origin AND r.door = verified_door
                    AND r.state = 'ready' AND r.manifest_hash IS NOT NULL AND r.private_rules IS NOT NULL
                    AND lease.origin = r.origin AND lease.door = r.door
                    AND lease.writer_rules = r.writer_rules AND lease.viewer_build = compatible_build
                    AND lease.leased_until > statement_timestamp()
                    AND ((bound_release IS NULL AND bound_generation IS NULL)
                         OR (r.id::text = bound_release AND l.generation = bound_generation));
            $viewer$;

            ALTER FUNCTION artifact_viewer.read_screen(text, text, text, integer, text, bigint, text)
                OWNER TO artifact_viewer_owner;
            REVOKE CREATE ON SCHEMA artifact_viewer FROM artifact_viewer_owner;
            REVOKE ALL ON FUNCTION artifact_viewer.read_screen(text, text, text, integer, text, bigint, text)
                FROM PUBLIC;
            GRANT EXECUTE ON FUNCTION artifact_viewer.read_screen(text, text, text, integer, text, bigint, text)
                TO artifact_viewer;
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP FUNCTION artifact_viewer.read_screen(text, text, text, integer, text, bigint, text);
            DROP SCHEMA artifact_viewer;
            REVOKE ALL ON public.artifacts, public.artifact_versions, public.artifact_links,
                public.artifact_releases, public.artifact_release_screens, public.artifact_link_lease
                FROM artifact_viewer_owner;
            SQL);
    }
};
