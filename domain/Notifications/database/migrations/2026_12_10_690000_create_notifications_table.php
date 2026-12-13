<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A notice for one actor: what happened, in a title and a line, until they have read it. Its number comes from a sequence of its own, journal-wide.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE notifications_number_seq START WITH 1');

        Schema::create('notifications', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64);
            $table->unsignedBigInteger('number')->unique();
            $table->string('title', 200);
            $table->text('text');

            $table->string('recipient', 64);
            $table->string('status', 16);

            $table->timestampsTz();
        });

        DB::statement('ALTER SEQUENCE notifications_number_seq OWNED BY notifications.number');
    }
};
