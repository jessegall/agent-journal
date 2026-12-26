<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The one setting the program that answers the hooks around tools may read, apart from all others.
 */
return new class extends Migration
{
    /**
     * Creates the hook_settings view.
     */
    public function up(): void
    {
        DB::statement("create view hook_settings as select key, value from setting_values where key = 'hooks.prepare_answers'");
    }
};
