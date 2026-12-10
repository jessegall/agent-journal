<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A run an agent started with start_process runs as one docker exec in its own container: the run keeps that
 * container, the session that asked, the exec, the process group it named and where its stop stands. A host run keeps
 * none of these.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_runs', function (Blueprint $table) {
            $table->string('origin', 16)->default('host');
            $table->char('initiating_session_id', 26)->nullable();
            $table->string('container_id', 128)->nullable();
            $table->string('exec_id', 128)->nullable();
            $table->unsignedInteger('process_group_id')->nullable();
            $table->timestampTz('watched_accepted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('process_runs', function (Blueprint $table) {
            $table->dropColumn(['origin', 'initiating_session_id', 'container_id', 'exec_id', 'process_group_id', 'watched_accepted_at']);
        });
    }
};
