<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A file stored in an inbox, given to a message when the message is made; gone with its inbox.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('uploads', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('inbox_id')->constrained('inboxes')->cascadeOnDelete();
            $table->foreignUlid('message_id')->nullable()->constrained('messages')->cascadeOnDelete();

            $table->string('actor_id', 64);
            $table->string('name', 255);
            $table->string('mime_type', 128);

            $table->unsignedBigInteger('size');
            $table->string('stored_path', 512);
            $table->timestampTz('created_at');

            $table->index('message_id');
            $table->index('actor_id');
        });
    }
};
