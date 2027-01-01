<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The one lease of the shared pages: at which address they open, until when, of which types and by which writer. It
 * starts closed. All times are in UTC.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shared_link_lease', static function (Blueprint $table): void {
            $table->string('id', 16)->primary();
            $table->timestampTz('leased_until')->nullable();
            $table->string('origin', 255)->nullable();
            $table->string('door', 16)->nullable();
            $table->string('viewer_build', 64)->nullable();
            $table->string('writer_rules', 64)->nullable();
            $table->unsignedInteger('oldest_safe_copy')->nullable();
            $table->jsonb('types')->nullable();
            $table->unsignedBigInteger('revision')->default(0);
            $table->timestampsTz();
        });
    }
};
