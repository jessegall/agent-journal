<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A standing instruction for the whole project. Its number comes from a sequence of its own, journal-wide.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE rules_number_seq START WITH 1');

        Schema::create('rules', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64);
            $table->unsignedBigInteger('number')->unique();

            $table->string('text', 2000);
            $table->string('status', 16);

            $table->timestampsTz();
        });

        DB::statement('ALTER SEQUENCE rules_number_seq OWNED BY rules.number');
    }
};
