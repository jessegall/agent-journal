<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps when and by whom a repository was taken off the list of a chat, so that user can put it back as it was.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_repositories', static function (Blueprint $table): void {
            $table->timestampTz('removed_at')->nullable();
            $table->ulid('removed_by_actor_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('chat_repositories', static function (Blueprint $table): void {
            $table->dropColumn(['removed_at', 'removed_by_actor_id']);
        });
    }
};
