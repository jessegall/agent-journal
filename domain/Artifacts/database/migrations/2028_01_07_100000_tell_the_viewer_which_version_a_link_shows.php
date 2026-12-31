<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tells the page of a shared artifact which version it shows, beside its title.
 */
return new #[RunsBesideOldVersion('The old page reads past the version.')] class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            GRANT CREATE ON SCHEMA artifact_viewer TO artifact_viewer_owner;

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
                        'title', r.title, 'version', r.version, 'kind', r.type, 'expiresAt', l.expires_at,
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

            REVOKE CREATE ON SCHEMA artifact_viewer FROM artifact_viewer_owner;
            SQL);
    }
};
