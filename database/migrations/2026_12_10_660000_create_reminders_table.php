<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Something to do at a time: a title and when it is due. Its number comes from a sequence of its own, journal-wide.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE reminders_number_seq START WITH 1');

        Schema::create('reminders', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64);
            $table->unsignedBigInteger('number')->unique();
            $table->string('title', 400);
            $table->timestampTz('due_at');
            $table->string('status', 16);
            $table->timestampsTz();
        });

        DB::statement('ALTER SEQUENCE reminders_number_seq OWNED BY reminders.number');
    }
};
