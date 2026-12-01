<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A session of an agent: the driver and account it runs on, the model and effort chosen, its pinned profile,
        // and the container of its current run.
        Schema::create('agent_sessions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('agent_id')->index();
            $table->ulid('parent_session_id')->nullable()->index();
            $table->string('driver_key', 64);
            $table->ulid('account_id')->index();
            $table->string('model', 128);
            $table->string('effort', 32);
            $table->string('profile_key', 128);
            $table->unsignedInteger('profile_revision');
            $table->ulid('skill_generation_id')->nullable();
            $table->json('skill_keys')->default('[]');
            $table->string('container_id', 128)->nullable();
            $table->string('turn_status', 16)->default('idle');
            $table->string('status', 16)->default('active');
            $table->timestampTz('ended_at')->nullable();
            $table->timestampTz('last_heartbeat_at')->nullable();
            $table->timestampsTz();

            $table->index(['status', 'last_heartbeat_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_sessions');
    }
};
