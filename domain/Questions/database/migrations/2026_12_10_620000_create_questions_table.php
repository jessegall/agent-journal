<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A choice only the user can make, asked with its context and answered once. Its number comes from a sequence of its own, journal-wide.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE questions_number_seq START WITH 1');

        Schema::create('questions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64);
            $table->unsignedBigInteger('number')->unique();
            $table->string('title', 60);

            $table->text('context');
            $table->text('answer')->nullable();

            $table->string('status', 16);
            $table->timestampsTz();
        });

        DB::statement('ALTER SEQUENCE questions_number_seq OWNED BY questions.number');
    }
};
