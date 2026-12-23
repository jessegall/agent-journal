<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps where each user opens a floating card of the chat, while that is not under its button.
     */
    public function up(): void
    {
        Schema::create('chat_card_placements', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('actor_id');
            $table->string('card_key', 40);
            $table->string('place', 20);
            $table->unique(['actor_id', 'card_key']);
        });
    }
};
