<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A task: one unit of work with a journal-wide number from its own sequence, a title, a brief, a status and an outcome.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE tasks_number_seq START WITH 1');

        Schema::create('tasks', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64);
            $table->unsignedBigInteger('number')->unique();
            $table->string('title', 200);
            $table->text('brief')->nullable();
            $table->string('status', 16);
            $table->text('outcome')->nullable();
            $table->timestampsTz();
        });

        DB::statement('ALTER SEQUENCE tasks_number_seq OWNED BY tasks.number');
    }
};
