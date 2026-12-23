<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An automation that repeats keeps the first time it has not handled beside the moment it may run next, and one row of
 * its runs can stand for several times that were skipped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('automations', static function (Blueprint $table): void {
            $table->timestampTz('slot_at')->nullable();
        });

        DB::table('automations')->whereNotNull('next_at')->update(['slot_at' => DB::raw('next_at')]);

        Schema::table('automation_runs', static function (Blueprint $table): void {
            $table->unsignedInteger('times')->default(1);
            $table->timestampTz('scheduled_until')->nullable();
        });
    }
};
