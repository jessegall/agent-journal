<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Lets the viewer give the playing file of a copy: to visitors of a link that plays it, and to its maker who previews
 * it, whose preview it then notes. The display of a link says whether it plays.
 */
return new #[RunsBesideOldVersion('The old viewer ignores what the display now says about playing.')] class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            GRANT SELECT (plays) ON public.artifact_links TO artifact_viewer_owner;
            GRANT SELECT (play_length, play_digest, safe_play_number, preview_digest, preview_ends_at),
                UPDATE (previewed_at) ON public.artifact_releases TO artifact_viewer_owner;
            GRANT SELECT (oldest_safe_play) ON public.artifact_link_lease TO artifact_viewer_owner;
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
                        'comments', l.comments_open,
                        'plays', l.plays AND r.play_digest IS NOT NULL
                            AND r.safe_play_number >= lease.oldest_safe_play,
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
                    AND r.safe_copy_number >= lease.oldest_safe_copy AND lease.viewer_build = compatible_build
                    AND lease.leased_until > statement_timestamp()
                    AND ((bound_release IS NULL AND bound_generation IS NULL)
                         OR (r.id::text = bound_release AND l.generation = bound_generation));
            $viewer$;

            CREATE OR REPLACE FUNCTION artifact_viewer.read_play(
                link_digest text, verified_origin text, verified_door text,
                bound_release text, bound_generation bigint, compatible_build text
            ) RETURNS TABLE (
                release_id text, generation bigint, length bigint, digest text, display text
            )
            LANGUAGE sql STABLE SECURITY DEFINER
            SET search_path = pg_catalog, pg_temp
            AS $viewer$
                SELECT r.id::text, l.generation, r.play_length::bigint, r.play_digest::text, NULL::text
                FROM public.artifact_links AS l
                JOIN public.artifact_releases AS r ON r.id = l.release_id AND r.artifact_id = l.artifact_id
                JOIN public.artifacts AS a ON a.id = r.artifact_id
                JOIN public.artifact_versions AS v ON v.artifact_id = a.id AND v.number = r.version
                JOIN public.artifact_link_lease AS lease ON lease.id = 'journal'
                WHERE l.secret_digest = link_digest::character(64)
                    AND length(link_digest) = 64
                    AND l.ended_at IS NULL AND (l.never_ends OR l.expires_at > statement_timestamp())
                    AND r.origin = verified_origin AND r.door = verified_door
                    AND r.state = 'ready' AND r.manifest_hash IS NOT NULL AND r.private_rules IS NOT NULL
                    AND lease.origin = r.origin AND lease.door = r.door
                    AND r.safe_copy_number >= lease.oldest_safe_copy AND lease.viewer_build = compatible_build
                    AND lease.leased_until > statement_timestamp()
                    AND l.plays AND r.play_digest IS NOT NULL AND r.safe_play_number >= lease.oldest_safe_play
                    AND r.id::text = bound_release AND l.generation = bound_generation;
            $viewer$;

            CREATE OR REPLACE FUNCTION artifact_viewer.read_preview(
                key_digest text, verified_origin text, verified_door text, screen_position integer,
                bound_release text, compatible_build text
            ) RETURNS TABLE (
                release_id text, generation bigint, length bigint, digest text, display text
            )
            LANGUAGE sql STABLE SECURITY DEFINER
            SET search_path = pg_catalog, pg_temp
            AS $viewer$
                SELECT r.id::text, 0::bigint, s.length, s.digest::text,
                    CASE WHEN bound_release IS NULL THEN jsonb_build_object(
                        'title', r.title, 'version', r.version, 'kind', r.type, 'expiresAt', r.preview_ends_at,
                        'comments', false,
                        'plays', r.play_digest IS NOT NULL AND r.safe_play_number >= lease.oldest_safe_play,
                        'screens', (SELECT jsonb_agg(to_jsonb(screen) ORDER BY screen.position)
                                    FROM (SELECT position, caption, width, height
                                          FROM public.artifact_release_screens WHERE release_id = r.id
                                          ORDER BY position LIMIT 60) AS screen)
                    )::text END
                FROM public.artifact_releases AS r
                JOIN public.artifacts AS a ON a.id = r.artifact_id
                JOIN public.artifact_versions AS v ON v.artifact_id = a.id AND v.number = r.version
                JOIN public.artifact_release_screens AS s ON s.release_id = r.id AND s.position = screen_position
                JOIN public.artifact_link_lease AS lease ON lease.id = 'journal'
                WHERE r.preview_digest = key_digest::character(64)
                    AND length(key_digest) = 64
                    AND r.preview_ends_at > statement_timestamp()
                    AND r.origin = verified_origin AND r.door = verified_door
                    AND r.state = 'ready' AND r.manifest_hash IS NOT NULL AND r.private_rules IS NOT NULL
                    AND lease.origin = r.origin AND lease.door = r.door
                    AND r.safe_copy_number >= lease.oldest_safe_copy AND lease.viewer_build = compatible_build
                    AND lease.leased_until > statement_timestamp()
                    AND (bound_release IS NULL OR r.id::text = bound_release);
            $viewer$;

            CREATE OR REPLACE FUNCTION artifact_viewer.read_play_preview(
                key_digest text, verified_origin text, verified_door text,
                bound_release text, compatible_build text
            ) RETURNS TABLE (
                release_id text, generation bigint, length bigint, digest text, display text
            )
            LANGUAGE sql STABLE SECURITY DEFINER
            SET search_path = pg_catalog, pg_temp
            AS $viewer$
                SELECT r.id::text, 0::bigint, r.play_length::bigint, r.play_digest::text, NULL::text
                FROM public.artifact_releases AS r
                JOIN public.artifacts AS a ON a.id = r.artifact_id
                JOIN public.artifact_versions AS v ON v.artifact_id = a.id AND v.number = r.version
                JOIN public.artifact_link_lease AS lease ON lease.id = 'journal'
                WHERE r.preview_digest = key_digest::character(64)
                    AND length(key_digest) = 64
                    AND r.preview_ends_at > statement_timestamp()
                    AND r.origin = verified_origin AND r.door = verified_door
                    AND r.state = 'ready' AND r.manifest_hash IS NOT NULL AND r.private_rules IS NOT NULL
                    AND lease.origin = r.origin AND lease.door = r.door
                    AND r.safe_copy_number >= lease.oldest_safe_copy AND lease.viewer_build = compatible_build
                    AND lease.leased_until > statement_timestamp()
                    AND r.play_digest IS NOT NULL AND r.safe_play_number >= lease.oldest_safe_play
                    AND r.id::text = bound_release;
            $viewer$;

            CREATE OR REPLACE FUNCTION artifact_viewer.note_preview(
                key_digest text, verified_origin text, verified_door text,
                bound_release text, compatible_build text
            ) RETURNS boolean
            LANGUAGE sql VOLATILE SECURITY DEFINER
            SET search_path = pg_catalog, pg_temp
            AS $viewer$
                WITH noted AS (
                    UPDATE public.artifact_releases AS target SET previewed_at = statement_timestamp()
                    WHERE target.id = bound_release::character(26)
                        -- Asked again of the row as it is written, which may have got another key meanwhile.
                        AND target.preview_digest = key_digest::character(64)
                        AND EXISTS (SELECT FROM artifact_viewer.read_play_preview(
                            key_digest, verified_origin, verified_door, bound_release, compatible_build))
                    RETURNING 1
                )
                SELECT EXISTS (SELECT FROM noted);
            $viewer$;

            ALTER FUNCTION artifact_viewer.read_play(text, text, text, text, bigint, text)
                OWNER TO artifact_viewer_owner;
            ALTER FUNCTION artifact_viewer.read_preview(text, text, text, integer, text, text)
                OWNER TO artifact_viewer_owner;
            ALTER FUNCTION artifact_viewer.read_play_preview(text, text, text, text, text)
                OWNER TO artifact_viewer_owner;
            ALTER FUNCTION artifact_viewer.note_preview(text, text, text, text, text)
                OWNER TO artifact_viewer_owner;
            REVOKE ALL ON FUNCTION
                artifact_viewer.read_play(text, text, text, text, bigint, text),
                artifact_viewer.read_preview(text, text, text, integer, text, text),
                artifact_viewer.read_play_preview(text, text, text, text, text),
                artifact_viewer.note_preview(text, text, text, text, text)
                FROM PUBLIC;
            GRANT EXECUTE ON FUNCTION
                artifact_viewer.read_play(text, text, text, text, bigint, text),
                artifact_viewer.read_preview(text, text, text, integer, text, text),
                artifact_viewer.read_play_preview(text, text, text, text, text),
                artifact_viewer.note_preview(text, text, text, text, text)
                TO artifact_viewer;
            REVOKE CREATE ON SCHEMA artifact_viewer FROM artifact_viewer_owner;
            SQL);
    }
};
