<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The chats that asked for the browser that takes screenshots, and how far its installation came.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('browser_installs', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('inbox_id')->unique()->constrained('inboxes')->cascadeOnDelete();
            $table->ulid('actor_id')->index();
            $table->string('state')->index();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('browser_installs');
    }
};
