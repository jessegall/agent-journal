<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What is pinned at the top of each chat: a few words, and the record, message or web address they open.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_pins', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('inbox_id');
            $table->ulid('actor_id');

            $table->string('text', 120);
            $table->string('destination', 2000);

            $table->timestampTz('pinned_at');
            $table->timestampsTz();
            $table->unique(['inbox_id', 'destination']);
        });
    }
};
