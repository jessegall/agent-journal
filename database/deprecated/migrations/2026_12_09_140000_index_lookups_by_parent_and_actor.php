<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each lookup by a parent row or an actor has an index that leads with it: a message's uploads, a reader's
 * handlings, a worktree's operation, a claimed dispatch and a sender's messages.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('uploads', function (Blueprint $table): void {
            $table->index(['message_id', 'created_at']);
        });

        Schema::table('message_handlings', function (Blueprint $table): void {
            $table->index(['reader_type', 'reader_id']);
        });

        Schema::table('project_worktrees', function (Blueprint $table): void {
            $table->index('operation_id');
        });

        Schema::table('turn_dispatches', function (Blueprint $table): void {
            $table->index('claim');
        });

        Schema::table('messages', function (Blueprint $table): void {
            $table->index(['sender_type', 'sender_id']);
        });
    }
};
