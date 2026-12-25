<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Books with their chapters, their pages and every text a page had. The number of a book comes from a sequence of its own.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE books_number_seq START WITH 1');

        Schema::create('books', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64)->index();
            $table->unsignedBigInteger('number')->unique();

            $table->string('title', 200);
            $table->string('summary', 400)->nullable();
            $table->string('type', 32);

            $table->foreignUlid('project_id')->nullable()->index()->constrained('projects')->nullOnDelete();
            $table->timestampsTz();
        });

        DB::statement('ALTER SEQUENCE books_number_seq OWNED BY books.number');

        Schema::create('book_chapters', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('book_id')->constrained('books')->cascadeOnDelete();
            $table->string('title', 200);
            $table->unsignedInteger('position');
            $table->timestampsTz();

            $table->index(['book_id', 'position']);
        });

        Schema::create('book_pages', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('book_id')->index()->constrained('books')->cascadeOnDelete();
            $table->foreignUlid('chapter_id')->constrained('book_chapters')->cascadeOnDelete();

            $table->unsignedInteger('position');

            $table->string('title', 200);
            $table->text('body')->nullable();
            $table->string('status', 16);
            $table->unsignedInteger('text_version');
            $table->timestampsTz();

            $table->index(['chapter_id', 'position']);
        });

        Schema::create('book_page_revisions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('page_id')->constrained('book_pages')->cascadeOnDelete();
            $table->unsignedInteger('number');

            $table->string('actor_id', 64);
            $table->string('title', 200);

            $table->text('body')->nullable();
            $table->timestampTz('created_at');

            $table->unique(['page_id', 'number']);
        });
    }
};
