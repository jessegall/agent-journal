<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lasting knowledge about the project, revised and referred to later. Its number comes from a sequence of its own, journal-wide.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE documents_number_seq START WITH 1');

        Schema::create('documents', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64);
            $table->unsignedBigInteger('number')->unique();

            $table->string('title', 200);
            $table->string('abstract', 400)->nullable();

            $table->text('body')->nullable();
            $table->string('status', 16);
            $table->timestampsTz();
        });

        DB::statement('ALTER SEQUENCE documents_number_seq OWNED BY documents.number');
    }
};
