<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rust answers every hook around a tool, so nobody chooses that any more.
 */
return new class extends Migration
{
    /**
     * Drops the hook_settings view, and the choices that were made for the two settings that are gone.
     */
    public function up(): void
    {
        DB::statement('drop view if exists hook_settings');

        DB::table('setting_values')->whereIn('key', ['hooks.prepare_answers', 'hooks.compare_readings'])->delete();
    }
};
