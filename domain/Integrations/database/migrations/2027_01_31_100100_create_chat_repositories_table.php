<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The repositories on the list of a chat, each by its address. One without a name stands for every repository of the
 * owner.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_repositories', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('inbox_id')->constrained('inboxes')->cascadeOnDelete();
            $table->string('host');
            $table->string('owner');
            $table->string('name')->nullable();
            $table->ulid('project_id')->nullable();
            $table->ulid('actor_id');
            $table->timestampsTz();

            $table->unique(['inbox_id', 'host', 'owner', 'name'])->nullsNotDistinct();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_repositories');
    }
};
