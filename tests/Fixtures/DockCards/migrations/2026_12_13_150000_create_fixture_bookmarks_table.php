<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The bookmarks of the fixture domain that adds its own card to the dock.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fixture_bookmarks', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('title', 120);
            $table->timestampsTz();
        });
    }
};
