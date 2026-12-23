<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps when each user last opened a pin at the top of a chat.
     */
    public function up(): void
    {
        Schema::create('chat_pin_openings', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('chat_pin_id')->constrained('chat_pins')->cascadeOnDelete();
            $table->ulid('actor_id');
            $table->timestampTz('opened_at');
            $table->timestampsTz();
            $table->unique(['chat_pin_id', 'actor_id']);
        });
    }
};
