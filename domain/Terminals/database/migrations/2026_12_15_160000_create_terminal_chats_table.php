<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A chat started in a linked folder on a user's machine: its owner, its agent, the inbox they talk in, the project, the
 * run its program reports to, and the start code that makes a repeated start find the same chat.
 */
return new class extends Migration
{
    /**
     * Creates the table of terminal chats.
     */
    public function up(): void
    {
        Schema::create('terminal_chats', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('owner_id');
            $table->ulid('agent_actor_id')->unique();
            $table->ulid('inbox_id');

            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->ulid('driver_run_id');
            $table->text('start_code')->unique();
            $table->timestampsTz();
        });
    }

    /**
     * Drops the table again.
     */
    public function down(): void
    {
        Schema::dropIfExists('terminal_chats');
    }
};
