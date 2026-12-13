<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Instructions an agent reads before a kind of work: a name, when to read it, and its Markdown body. Its number comes from a sequence of its own, journal-wide.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE skills_number_seq START WITH 1');

        Schema::create('skills', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64);
            $table->unsignedBigInteger('number')->unique();

            $table->string('name', 120);
            $table->string('description', 400);

            $table->text('body');
            $table->timestampsTz();
        });

        DB::statement('ALTER SEQUENCE skills_number_seq OWNED BY skills.number');
    }
};
