<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps when a session was last used as exactly as the moment of a message, so an agent that comes back to a driver
 * reads only what was written after it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agent_sessions', function (Blueprint $table): void {
            $table->timestampTz('created_at', 6)->nullable()->change();
            $table->timestampTz('updated_at', 6)->nullable()->change();
        });
    }
};
