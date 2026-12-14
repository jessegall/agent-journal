<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Forgets the agreements that name no fingerprint, so a delete asks again, and keeps each volume of a deleted project
     * with the fingerprint its owner agreed to, unknown for those deleted before.
     */
    public function up(): void
    {
        DB::statement('update storage_operations set agreed_files = null');

        DB::statement(<<<'SQL'
            update project_leftovers set volumes = coalesce((
                select jsonb_agg(jsonb_build_object('volume', kept, 'agreedFingerprint', ''))
                from jsonb_array_elements(volumes) as kept
            ), '[]')
            SQL);
    }
};
