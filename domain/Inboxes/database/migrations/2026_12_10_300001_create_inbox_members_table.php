<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who is in an inbox: one row per member, gone with its inbox.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inbox_members', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('inbox_id')->constrained('inboxes')->cascadeOnDelete();
            $table->string('actor_key', 64);
            $table->timestampTz('created_at');
            $table->unique(['inbox_id', 'actor_key']);
            $table->index('actor_key');
        });
    }
};
