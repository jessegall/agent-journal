<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A turn waiting for the dispatcher to start it: its request, when it is next due and the claim of the dispatcher that
 * holds it. A started or closed request keeps its row with no due time, so it never starts twice. The reserved turns
 * left by the queue that came before are handed to the dispatcher as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('turn_dispatches', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->jsonb('request')->nullable();
            $table->timestampTz('due_at')->nullable();
            $table->uuid('claim')->nullable();
            $table->timestampsTz();
        });

        DB::statement('CREATE INDEX turn_dispatches_due ON turn_dispatches (due_at, id) WHERE due_at IS NOT NULL');
        DB::statement(
            "INSERT INTO turn_dispatches (id, due_at, created_at, updated_at)
            SELECT id, now(), now(), now() FROM session_turns WHERE status = 'reserved'
            ON CONFLICT DO NOTHING"
        );
    }
};
