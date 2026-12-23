<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps what a user set for one chat; a chat without a row has every setting as it is by default.
     */
    public function up(): void
    {
        Schema::create('chat_settings', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('inbox_id')->unique()->constrained('inboxes')->cascadeOnDelete();
            $table->boolean('lets_subagents_read_outside')->default(false);
        });
    }
};
