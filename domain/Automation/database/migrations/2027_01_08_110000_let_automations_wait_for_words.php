<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps one word of what an automation waits for, by which a message finds it, and what led to each run.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('automations', static function (Blueprint $table): void {
            $table->string('said_word')->nullable();

            $table->index(['place', 'said_word']);
        });

        Schema::table('automation_runs', static function (Blueprint $table): void {
            $table->jsonb('cause')->nullable();
        });
    }
};
