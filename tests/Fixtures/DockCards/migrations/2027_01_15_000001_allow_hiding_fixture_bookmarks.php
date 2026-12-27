<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Allows tests to change which bookmarks are offered.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixture_bookmarks', function (Blueprint $table): void {
            $table->boolean('is_hidden')->default(false);
        });
    }
};
