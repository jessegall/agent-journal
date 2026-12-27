<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps when a machine run's wait was announced and when its place was freed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('machine_agents', static function (Blueprint $table): void {
            $table->timestampTz('ended_at')->nullable();
            $table->timestampTz('wait_reported_at')->nullable();
            $table->jsonb('preparation')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('machine_agents', static function (Blueprint $table): void {
            $table->dropColumn(['ended_at', 'wait_reported_at', 'preparation']);
        });
    }
};
