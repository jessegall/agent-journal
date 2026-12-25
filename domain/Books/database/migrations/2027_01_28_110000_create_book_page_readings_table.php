<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The text of each page of a book as somebody read it last, so the page can show what is new since.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_page_readings', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('page_id')->constrained('book_pages')->cascadeOnDelete();
            $table->string('actor_id', 64);

            $table->text('body')->nullable();
            $table->unsignedInteger('text_version');
            $table->timestampsTz();

            $table->unique(['page_id', 'actor_id']);
            $table->index('actor_id');
        });
    }
};
