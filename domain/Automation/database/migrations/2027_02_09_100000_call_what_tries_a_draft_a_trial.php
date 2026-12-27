<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Gives every automation that only tries a draft the status of a trial.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('automations')->where('status', 'draft')->update(['status' => 'trial']);
    }

    public function down(): void
    {
        DB::table('automations')->where('status', 'trial')->update(['status' => 'draft']);
    }
};
