<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Opening web pages is no longer a part of reading: every profile whose agents read keeps the web, except the one that
 * reviews the check of a plugin, whose agent only reads files.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::update(<<<'SQL'
            update profiles
            set access = jsonb_set(access, '{tools}', (access -> 'tools') || '["web"]'::jsonb)
            where access -> 'tools' @> '["read"]'::jsonb
                and not access -> 'tools' @> '["web"]'::jsonb
                and coalesce(key, '') <> 'plugins.reviewer'
            SQL);
    }

    public function down(): void
    {
        DB::update(<<<'SQL'
            update profiles
            set access = jsonb_set(access, '{tools}', (access -> 'tools') - 'web')
            where access -> 'tools' @> '["web"]'::jsonb
            SQL);
    }
};
