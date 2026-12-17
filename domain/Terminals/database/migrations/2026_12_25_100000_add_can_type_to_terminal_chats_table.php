<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether a terminal chat's terminal can type a waiting message into its program, so typing is offered only where it can.
 */
return new class extends Migration
{
    /**
     * Adds whether the chat's terminal can type into its program.
     */
    public function up(): void
    {
        Schema::table('terminal_chats', function (Blueprint $table): void {
            $table->boolean('can_type')->default(true);
        });
    }
};
