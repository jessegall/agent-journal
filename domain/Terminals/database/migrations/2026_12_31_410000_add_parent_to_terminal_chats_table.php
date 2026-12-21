<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The agent that started a terminal chat as its subagent, which runs without a window beside its own terminal.
 */
return new class extends Migration
{
    /**
     * Adds the actor of the parent.
     */
    public function up(): void
    {
        Schema::table('terminal_chats', function (Blueprint $table): void {
            $table->string('parent_actor_id', 26)->nullable()->index();
        });
    }
};
