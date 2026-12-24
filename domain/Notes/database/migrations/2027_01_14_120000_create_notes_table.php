<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A fact kept with a project. Its number comes from a sequence of its own, journal-wide.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE notes_number_seq START WITH 1');

        Schema::create('notes', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('actor_id', 64);
            $table->string('changed_by_actor_id', 64)->nullable();

            $table->unsignedBigInteger('number')->unique();
            $table->ulid('project_id')->nullable();

            $table->string('title', 200);
            $table->text('text');

            $table->timestampsTz();

            $table->foreign('project_id')->references('id')->on('projects')->restrictOnDelete();
            $table->index(['project_id', 'title']);
        });

        DB::statement('ALTER SEQUENCE notes_number_seq OWNED BY notes.number');
    }
};
