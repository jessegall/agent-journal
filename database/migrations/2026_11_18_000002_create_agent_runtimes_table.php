<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_runtimes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('agent_session_id')->unique();
            $table->ulid('host_id')->index();
            $table->string('driver_type', 16);
            $table->boolean('remember')->default(false);
            $table->string('driver_key', 128);
            $table->string('family', 64);
            // The conversation a runtime the journal opens itself continues in every turn; none for one a host opens.
            $table->string('conversation_id', 128)->nullable();
            $table->timestampTz('conversation_named_at')->nullable();
            // When the journal proved the installed build of a runtime it opens itself, before its first turn.
            $table->timestampTz('start_proven_at')->nullable();
            $table->string('driver_label', 64);
            $table->boolean('has_screen')->default(false);
            $table->string('driver_build', 64);
            $table->string('profile', 64);
            $table->text('canonical_folder');
            $table->string('activity', 32);
            $table->string('pause_reason', 32);
            $table->string('requested_model')->nullable();
            $table->string('staged_model')->nullable();
            $table->string('observed_model')->nullable();
            $table->string('requested_effort', 32)->nullable();
            $table->string('staged_effort', 32)->nullable();
            $table->string('observed_effort', 32)->nullable();
            $table->timestampTz('settings_observed_at')->nullable();
            $table->text('start_grant')->nullable();
            $table->unsignedInteger('process_generation')->default(0);
            $table->timestampTz('generation_started_at')->nullable();
            $table->timestampTz('last_observed_at')->nullable();
            // How many observations the host has reported, so a later one is told from a delayed earlier one.
            $table->unsignedBigInteger('observation_sequence')->default(0);
            $table->unsignedInteger('row_version')->default(1);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_runtimes');
    }
};
