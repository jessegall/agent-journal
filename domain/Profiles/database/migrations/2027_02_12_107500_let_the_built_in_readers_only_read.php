<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The agents of the built-in profiles for research and reviews only read, so they work in the folder of the agent that
 * starts them. A profile whose tools or folders a user chose keeps those.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::update(<<<'SQL'
            update profiles
            set access = access || '{"onlyReads": true}'::jsonb
            where shipped_key in ('researcher', 'reviewer')
                and coalesce(access -> 'tools', '[]'::jsonb) = '[]'::jsonb
                and coalesce(access -> 'folders', '[]'::jsonb) = '[]'::jsonb
            SQL);
    }

    public function down(): void
    {
        DB::update(<<<'SQL'
            update profiles
            set access = access - 'onlyReads'
            where shipped_key in ('researcher', 'reviewer')
            SQL);
    }
};
