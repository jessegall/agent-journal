<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps a deleted page or chapter of a book with who deleted it and when, so it can be put back.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['book_chapters', 'book_pages'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->timestampTz('deleted_at')->nullable();

                $table->string('deleter_id', 64)->nullable();
            });
        }
    }
};
