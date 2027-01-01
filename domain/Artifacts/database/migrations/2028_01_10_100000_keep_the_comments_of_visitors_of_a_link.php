<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps what visitors of a link write, apart from the comments of the journal. The viewer only adds them, through one
 * function, to a link that takes comments.
 */
return new #[RunsBesideOldVersion('The old viewer takes no comments.')] class extends Migration
{
    public function up(): void
    {
        Schema::table('artifact_links', static function (Blueprint $table): void {
            $table->boolean('comments_open')->default(false);
        });

        Schema::create('artifact_visitor_comments', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('artifact_id')->constrained('artifacts')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('name', 40);
            $table->string('body', 1000);
            $table->timestampTz('noticed_at')->nullable();
            $table->timestampTz('handled_at')->nullable();
            $table->timestampsTz();

            $table->index(['artifact_id', 'created_at']);
        });

        DB::unprepared(<<<'SQL'
            CREATE INDEX artifact_visitor_comments_waiting
                ON public.artifact_visitor_comments (artifact_id) WHERE handled_at IS NULL;
            CREATE INDEX artifact_visitor_comments_unnoticed
                ON public.artifact_visitor_comments (created_at) WHERE noticed_at IS NULL;
            GRANT SELECT (comments_open) ON public.artifact_links TO artifact_viewer_owner;
            GRANT INSERT, SELECT (artifact_id, handled_at) ON public.artifact_visitor_comments
                TO artifact_viewer_owner;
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

            CREATE OR REPLACE FUNCTION artifact_viewer.add_comment(
                link_digest text, verified_origin text, verified_door text, bound_release text,
                bound_generation bigint, compatible_build text, given_password text,
                comment_id text, writer text, words text
            ) RETURNS boolean
            LANGUAGE sql VOLATILE SECURITY DEFINER
            SET search_path = pg_catalog, pg_temp
            AS $viewer$
                WITH said AS MATERIALIZED (
                    SELECT btrim(regexp_replace(writer, '[\u0001-\u001F\u007F-\u009F\u00AD\u034F\u061C\u115F\u1160\u17B4\u17B5\u180B-\u180F\u200B-\u200F\u2028-\u202E\u2060-\u206F\u2800\u3164\uE000-\uF8FF\uFE00-\uFE0F\uFEFF\uFFA0\uFFF0-\uFFFB\u00A0\u1680\u2000-\u200A\u202F\u205F\u3000\U000E0000-\U000E0FFF]+', ' ', 'g'), ' ' || chr(160)) AS name,
                           btrim(regexp_replace(words, '[\u0001-\u001F\u007F-\u009F\u00AD\u034F\u061C\u115F\u1160\u17B4\u17B5\u180B-\u180F\u200B-\u200F\u2028-\u202E\u2060-\u206F\u2800\u3164\uE000-\uF8FF\uFE00-\uFE0F\uFEFF\uFFA0\uFFF0-\uFFFB\u00A0\u1680\u2000-\u200A\u202F\u205F\u3000\U000E0000-\U000E0FFF]+', ' ', 'g'), ' ' || chr(160)) AS body
                ), added AS (
                    INSERT INTO public.artifact_visitor_comments
                        (id, artifact_id, version, name, body, created_at, updated_at)
                    SELECT comment_id, l.artifact_id, r.version, said.name, said.body,
                           statement_timestamp(), statement_timestamp()
                    FROM said, public.artifact_links AS l
                    JOIN public.artifact_releases AS r ON r.id = l.release_id AND r.artifact_id = l.artifact_id
                    JOIN public.artifacts AS a ON a.id = r.artifact_id
                    JOIN public.artifact_versions AS v ON v.artifact_id = a.id AND v.number = r.version
                    JOIN public.artifact_link_lease AS lease ON lease.id = 'journal'
                    WHERE l.secret_digest = link_digest::character(64)
                        AND length(link_digest) = 64
                        AND l.ended_at IS NULL AND (l.never_ends OR l.expires_at > statement_timestamp())
                        AND l.password_digest IS NOT DISTINCT FROM given_password::character(64)
                        AND r.origin = verified_origin AND r.door = verified_door
                        AND r.state = 'ready' AND r.manifest_hash IS NOT NULL AND r.private_rules IS NOT NULL
                        AND lease.origin = r.origin AND lease.door = r.door
                        AND r.safe_copy_number >= lease.oldest_safe_copy AND lease.viewer_build = compatible_build
                        AND lease.leased_until > statement_timestamp()
                    AND r.id::text = bound_release AND l.generation = bound_generation
                    AND l.comments_open
                    AND comment_id ~ '^[0-7][0-9a-hjkmnp-tv-z]{25}$'
                    AND char_length(said.name) BETWEEN 1 AND 40 AND char_length(said.body) BETWEEN 1 AND 1000
                    AND (SELECT count(*) FROM (
                        SELECT 1 FROM public.artifact_visitor_comments AS c
                        WHERE c.artifact_id = l.artifact_id AND c.handled_at IS NULL LIMIT 200) AS of_link) < 200
                    AND (SELECT count(*) FROM (
                        SELECT 1 FROM public.artifact_visitor_comments AS c
                        JOIN public.artifact_links AS live ON live.artifact_id = c.artifact_id
                        WHERE c.handled_at IS NULL AND live.ended_at IS NULL
                            AND (live.never_ends OR live.expires_at > statement_timestamp())
                            AND live.comments_open
                        LIMIT 1000) AS in_all) < 1000
                    RETURNING 1
                )
                SELECT EXISTS (SELECT FROM added);
            $viewer$;

            ALTER FUNCTION artifact_viewer.add_comment(text, text, text, text, bigint, text, text, text, text, text)
                OWNER TO artifact_viewer_owner;
            REVOKE ALL ON FUNCTION artifact_viewer.add_comment(text, text, text, text, bigint, text, text, text, text, text)
                FROM PUBLIC;
            GRANT EXECUTE ON FUNCTION artifact_viewer.add_comment(text, text, text, text, bigint, text, text, text, text, text)
                TO artifact_viewer;
            REVOKE CREATE ON SCHEMA artifact_viewer FROM artifact_viewer_owner;
            SQL);
    }
};
