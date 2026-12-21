<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps each member's chat preferences with the chat features that use them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_preferences', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('inbox_id');
            $table->string('actor_id', 64);
            $table->boolean('is_favorite')->default(false);
            $table->double('pinned_position')->nullable();
            $table->double('tab_position')->nullable();
            $table->unique(['inbox_id', 'actor_id']);
            $table->index(['actor_id', 'is_favorite']);
            $table->foreign(['inbox_id', 'actor_id'])->references(['inbox_id', 'actor_id'])
                ->on('inbox_members')->cascadeOnDelete();
        });

        DB::statement(<<<'SQL'
            INSERT INTO chat_preferences (id, inbox_id, actor_id, is_favorite, pinned_position, tab_position)
            SELECT id, inbox_id, actor_id, is_favorite,
                   CASE WHEN is_pinned THEN tab_position END,
                   NULLIF(tab_position, extract(epoch FROM created_at)::double precision)
            FROM inbox_members
            WHERE is_pinned OR is_favorite OR tab_position <> extract(epoch FROM created_at)::double precision
            SQL);

        Schema::table('inbox_members', function (Blueprint $table): void {
            $table->dropColumn(['is_pinned', 'is_favorite', 'tab_position']);
        });
    }
};
