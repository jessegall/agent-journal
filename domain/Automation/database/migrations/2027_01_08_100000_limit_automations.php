<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An automation keeps its limit and when it ran last, so the limit holds also for a run its history lost. Each run
 * keeps what set it off.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('automations', static function (Blueprint $table): void {
            $table->string('limit', 16)->default('none');
            $table->timestampTz('last_run_at')->nullable();
        });

        Schema::table('automation_runs', static function (Blueprint $table): void {
            $table->string('cause', 16)->default('time');
        });
    }
};
