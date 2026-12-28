<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the store for the latest restart grant of each terminal chat.
     */
    public function up(): void
    {
        Schema::create('terminal_restart_codes', function (Blueprint $table) {
            $table->foreignUlid('terminal_chat_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('digest', 64);
            $table->timestampTz('expires_at');
        });
    }

    /**
     * Drops the store and its outstanding grants.
     */
    public function down(): void
    {
        Schema::dropIfExists('terminal_restart_codes');
    }
};
