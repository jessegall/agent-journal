<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_drivers', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('session_id')->unique()->constrained('agent_sessions')->cascadeOnDelete();
            $table->uuid('generation');
            $table->string('lifecycle');
            $table->string('resume_id')->nullable();
            $table->ulid('active_turn_id')->nullable();
            $table->timestampTz('idle_due_at')->nullable();
            $table->timestampsTz();
        });

        Schema::table('session_turns', function (Blueprint $table): void {
            $table->uuid('driver_generation')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('session_turns', function (Blueprint $table): void {
            $table->dropColumn('driver_generation');
        });

        Schema::dropIfExists('session_drivers');
    }
};
