<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lets a link ask for a password: the viewer opens it only with what the password gives.
 */
return new #[RunsBesideOldVersion('The old viewer opens no link that has a password.')] class extends Migration
{
    public function up(): void
    {
        Schema::table('artifact_links', static function (Blueprint $table): void {
            $table->char('password_digest', 64)->nullable();
        });

        DB::unprepared(<<<'SQL'
            GRANT SELECT (password_digest) ON public.artifact_links TO artifact_viewer_owner;
            GRANT CREATE ON SCHEMA artifact_viewer TO artifact_viewer_owner;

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
                    AND l.ended_at IS NULL AND (l.never_ends OR l.expires_at > statement_timestamp())
                    AND l.password_digest IS NULL
                    AND r.origin = verified_origin AND r.door = verified_door
                    AND r.state = 'ready' AND r.manifest_hash IS NOT NULL AND r.private_rules IS NOT NULL
                    AND lease.origin = r.origin AND lease.door = r.door
                    AND lease.writer_rules = r.writer_rules AND lease.viewer_build = compatible_build
                    AND lease.leased_until > statement_timestamp()
                    AND ((bound_release IS NULL AND bound_generation IS NULL)
                         OR (r.id::text = bound_release AND l.generation = bound_generation));
            $viewer$;

            CREATE OR REPLACE FUNCTION artifact_viewer.read_screen(
                link_digest text, verified_origin text, verified_door text, screen_position integer,
                bound_release text, bound_generation bigint, compatible_build text, given_password text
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
                    AND l.ended_at IS NULL AND (l.never_ends OR l.expires_at > statement_timestamp())
                    AND (bound_release IS NOT NULL
                         OR l.password_digest IS NOT DISTINCT FROM given_password::character(64))
                    AND r.origin = verified_origin AND r.door = verified_door
                    AND r.state = 'ready' AND r.manifest_hash IS NOT NULL AND r.private_rules IS NOT NULL
                    AND lease.origin = r.origin AND lease.door = r.door
                    AND lease.writer_rules = r.writer_rules AND lease.viewer_build = compatible_build
                    AND lease.leased_until > statement_timestamp()
                    AND ((bound_release IS NULL AND bound_generation IS NULL)
                         OR (r.id::text = bound_release AND l.generation = bound_generation));
            $viewer$;

            ALTER FUNCTION artifact_viewer.read_screen(text, text, text, integer, text, bigint, text, text)
                OWNER TO artifact_viewer_owner;
            REVOKE ALL ON FUNCTION artifact_viewer.read_screen(text, text, text, integer, text, bigint, text, text)
                FROM PUBLIC;
            GRANT EXECUTE ON FUNCTION artifact_viewer.read_screen(text, text, text, integer, text, bigint, text, text)
                TO artifact_viewer;

            DROP FUNCTION IF EXISTS artifact_viewer.asks_password(text);

            CREATE OR REPLACE FUNCTION artifact_viewer.asks_password(
                link_digest text, verified_origin text, verified_door text, compatible_build text
            ) RETURNS boolean
            LANGUAGE sql STABLE SECURITY DEFINER
            SET search_path = pg_catalog, pg_temp
            AS $viewer$
                SELECT EXISTS (
                    SELECT FROM public.artifact_links AS l
                    JOIN public.artifact_releases AS r ON r.id = l.release_id AND r.artifact_id = l.artifact_id
                    JOIN public.artifact_link_lease AS lease ON lease.id = 'journal'
                    WHERE l.secret_digest = link_digest::character(64)
                        AND length(link_digest) = 64
                        AND l.password_digest IS NOT NULL AND l.ended_at IS NULL
                        AND (l.never_ends OR l.expires_at > statement_timestamp())
                        AND r.origin = verified_origin AND r.door = verified_door AND r.state = 'ready'
                        AND lease.origin = r.origin AND lease.door = r.door
                        AND lease.writer_rules = r.writer_rules AND lease.viewer_build = compatible_build
                        AND lease.leased_until > statement_timestamp()
                );
            $viewer$;

            ALTER FUNCTION artifact_viewer.asks_password(text, text, text, text)
                OWNER TO artifact_viewer_owner;
            REVOKE ALL ON FUNCTION artifact_viewer.asks_password(text, text, text, text)
                FROM PUBLIC;
            GRANT EXECUTE ON FUNCTION artifact_viewer.asks_password(text, text, text, text)
                TO artifact_viewer;
            REVOKE CREATE ON SCHEMA artifact_viewer FROM artifact_viewer_owner;
            SQL);
    }
};
