<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The settings an agent starts with: which program and model it runs on, and the brief it starts from. Its number comes from a sequence of its own, journal-wide.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE profiles_number_seq START WITH 1');

        Schema::create('profiles', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64);
            $table->unsignedBigInteger('number')->unique();

            $table->string('name', 120);
            $table->string('program', 32);
            $table->string('model', 64);

            $table->text('brief');
            $table->timestampsTz();
        });

        DB::statement('ALTER SEQUENCE profiles_number_seq OWNED BY profiles.number');
    }
};
