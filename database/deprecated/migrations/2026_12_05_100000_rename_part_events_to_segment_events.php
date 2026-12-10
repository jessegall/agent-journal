<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A process event of a command's segment says segment, in its type and in its payload's key.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->rename('part', 'segment');
    }

    public function down(): void
    {
        $this->rename('segment', 'part');
    }

    private function rename(string $from, string $to): void
    {
        DB::update(
            'update process_events set type = ?::text || substr(type, ?::int) where type like ?',
            ["{$to}_", strlen($from) + 2, "{$from}\\_%"],
        );
        DB::update(
            'update process_events set payload = (payload - ?::text) || jsonb_build_object(?::text, payload -> ?::text) where jsonb_exists(payload, ?::text)',
            [$from, $to, $from, $from],
        );
        DB::update(
            "update process_events set payload = jsonb_set(payload, '{type}', to_jsonb(?::text || substr(payload ->> 'type', ?::int))) where payload ->> 'type' like ?",
            ["{$to}_", strlen($from) + 2, "{$from}\\_%"],
        );
    }
};
