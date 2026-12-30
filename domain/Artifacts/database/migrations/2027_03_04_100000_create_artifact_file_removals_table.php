<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The kept bytes whose removal is owed, so a worker that stops halfway leaves none behind.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artifact_file_removals', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->char('digest', 64)->unique();
            $table->timestampTz('not_before')->index();
            $table->timestampsTz();
        });
    }
};
