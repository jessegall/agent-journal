<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Adds to the words of each entry the commands of every tool it reaches, so a search for a command finds it.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            update toolkit_entries set words = concat_ws(' ', toolkit_entries.key, toolkit_entries.name, (
                select string_agg(distinct programs.name, ' ')
                from toolkit_revisions
                join toolkit_entries as tools on toolkit_revisions.reachable_keys @> to_jsonb(tools.key)
                cross join lateral jsonb_object_keys(tools.definition -> 'value' -> 'programs') as programs(name)
                where toolkit_revisions.toolkit_entry_id = toolkit_entries.id
                and toolkit_revisions.number = toolkit_entries.version
                and tools.type = 'tool'
            ))
            SQL);
    }
};
