<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether a terminal chat's program was started without its permission questions, so a continuation starts it the same
 * way.
 */
return new class extends Migration
{
    /**
     * Adds whether the chat skips its permission questions.
     */
    public function up(): void
    {
        Schema::table('terminal_chats', function (Blueprint $table): void {
            $table->boolean('skips_permissions')->default(false);
        });
    }
};
