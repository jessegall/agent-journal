<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lets the chapters and pages deleted from a book be read directly, the last deleted first. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['book_chapters', 'book_pages'] as $name) {
            Schema::table($name, static function (Blueprint $table): void {
                $table->index(['book_id', 'deleted_at', 'id']);
            });
        }
    }

    public function down(): void
    {
        foreach (['book_chapters', 'book_pages'] as $name) {
            Schema::table($name, static function (Blueprint $table): void {
                $table->dropIndex(['book_id', 'deleted_at', 'id']);
            });
        }
    }
};
