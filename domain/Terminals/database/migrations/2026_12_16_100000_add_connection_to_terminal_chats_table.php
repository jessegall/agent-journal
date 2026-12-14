<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether a terminal chat's program is connected, and until when it counts as connected without a new sign from it.
 */
return new class extends Migration
{
    /**
     * Adds the connection to the terminal chats.
     */
    public function up(): void
    {
        Schema::table('terminal_chats', function (Blueprint $table): void {
            $table->boolean('is_connected')->default(true);

            $table->timestampTz('connected_until')->useCurrent();
        });
    }
};
