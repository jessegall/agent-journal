<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A codebase the journal works in: its name and the folder it lives in on the host. Its number comes from a sequence of its own, journal-wide.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE projects_number_seq START WITH 1');

        Schema::create('projects', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64);
            $table->unsignedBigInteger('number')->unique();

            $table->string('name', 120);
            $table->string('folder', 400);

            $table->timestampsTz();
        });

        DB::statement('ALTER SEQUENCE projects_number_seq OWNED BY projects.number');
    }
};
