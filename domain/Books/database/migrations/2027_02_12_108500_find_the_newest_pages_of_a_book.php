<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Finds the pages of a book with a status, those that changed last first.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('book_pages', static function (Blueprint $table): void {
            $table->index(['book_id', 'status', 'updated_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('book_pages', static function (Blueprint $table): void {
            $table->dropIndex(['book_id', 'status', 'updated_at', 'id']);
        });
    }
};
