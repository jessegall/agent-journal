<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An agent: the named, numbered profile of one actor. Its number comes from a sequence of its own, so two agents made
 * at once never share one and a deleted agent's number is never given again.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE agents_number_seq START WITH 1');

        Schema::create('agents', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('actor_id')->unique()->constrained('actors')->restrictOnDelete();
            $table->unsignedBigInteger('number')->unique();

            $table->string('name', 120);
            $table->string('driver', 64);
            $table->string('model', 64);
            $table->string('account_id', 26)->nullable();

            $table->timestampsTz();
        });

        DB::statement('ALTER SEQUENCE agents_number_seq OWNED BY agents.number');
    }
};
