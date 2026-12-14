<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The work that moved a project's folder into a volume by itself stands as a copy; one still going on ends, and its folder
 * stays the project's folder.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('storage_operations')
            ->where('type', 'move-into-volume')
            ->where('status', 'running')
            ->update(['status' => 'failed']);

        DB::table('storage_operations')->where('type', 'move-into-volume')->update(['type' => 'copy']);
    }
};
