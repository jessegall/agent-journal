<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Records a run that waits for its separate copy and then starts on a machine.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machine_agents', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('machine_id')->constrained('machines')->cascadeOnDelete();
            $table->foreignUlid('terminal_chat_id')->constrained('terminal_chats')->cascadeOnDelete();
            $table->ulid('project_id');
            $table->ulid('run_id')->unique();
            $table->ulid('source_run_id');
            $table->string('start_commit', 64)->nullable();
            $table->text('start');
            $table->string('state', 24);
            $table->timestampsTz();

            $table->index(['machine_id', 'state']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machine_agents');
    }
};
