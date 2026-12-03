<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The files users attach to their messages: each belongs to the actor who uploaded it, keeps its name, type and size,
 * and names its stored file in the uploads place; the message that carries it is set once it is sent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('uploads', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_type');
            $table->string('actor_id');
            $table->foreignUlid('message_id')->nullable()->constrained('messages')->cascadeOnDelete();
            $table->string('name');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->string('stored_path');
            $table->timestampsTz();
            $table->index(['actor_type', 'actor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('uploads');
    }
};
