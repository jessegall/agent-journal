<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each turn of a session is one immutable request with exactly one durable winner, the origins it answers, and the
 * physical attempt it became; a session keeps its departure intent apart from any turn, and its frozen workspace names
 * its generation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_turns', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('session_id')->constrained('agent_sessions')->restrictOnDelete();
            $table->unsignedBigInteger('runtime_generation');
            $table->unsignedBigInteger('folder_generation')->nullable();
            $table->string('container_name')->unique();
            $table->ulid('live_session_claim')->nullable()->unique();
            $table->string('status', 16);
            $table->text('prompt');
            $table->string('container_id')->nullable();
            $table->timestampsTz();
            $table->index(['session_id', 'status']);
        });

        Schema::create('turn_origin_receipts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('turn_id')->constrained('session_turns')->restrictOnDelete();
            $table->string('origin_key');
            $table->timestampsTz();
            $table->unique(['turn_id', 'origin_key']);
        });

        Schema::table('agent_sessions', function (Blueprint $table) {
            $table->timestampTz('departure_requested_at')->nullable();
        });

        Schema::table('session_policies', function (Blueprint $table) {
            $table->string('scratch_identity')->nullable();
            $table->unsignedBigInteger('workspace_generation')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('session_policies', function (Blueprint $table) {
            $table->dropColumn(['scratch_identity', 'workspace_generation']);
        });

        Schema::table('agent_sessions', function (Blueprint $table) {
            $table->dropColumn('departure_requested_at');
        });

        Schema::dropIfExists('turn_origin_receipts');
        Schema::dropIfExists('session_turns');
    }
};
