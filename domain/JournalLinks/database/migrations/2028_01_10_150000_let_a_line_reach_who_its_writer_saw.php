<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps with each line what the writer saw, with each visit where the chat stood at the join, and reads lines by both.
 */
return new #[RunsBesideOldVersion('Columns with a default and a function only the new version reads.')] class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_guest_lines', static function (Blueprint $table): void {
            $table->json('seen_ids')->default('[]');
        });

        Schema::table('journal_guest_links', static function (Blueprint $table): void {
            $table->unsignedInteger('joined_number')->default(0);
        });

        DB::unprepared(<<<'SQL'
            GRANT SELECT (id, joined_number) ON public.journal_guest_links TO guest_chat_owner;
            GRANT SELECT (seen_ids) ON public.journal_guest_lines TO guest_chat_owner;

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
                        AND (line.original_number <= link.joined_number
                            OR jsonb_exists(line.seen_ids::jsonb, link.id::text))
                        AND (before_number IS NULL OR line.number < before_number)
                    ORDER BY line.number DESC
                    LIMIT 30
                ) AS newest
                ORDER BY newest.number;
            $guest$;
            SQL);
    }

    public function down(): void
    {
        Schema::table('journal_guest_lines', static function (Blueprint $table): void {
            $table->dropColumn('seen_ids');
        });

        Schema::table('journal_guest_links', static function (Blueprint $table): void {
            $table->dropColumn('joined_number');
        });
    }
};
