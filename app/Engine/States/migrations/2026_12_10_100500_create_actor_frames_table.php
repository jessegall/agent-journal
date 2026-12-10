<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every actor's stack of states: one frame per state, its stored name and its own values, the lowest depth at the
 * bottom.
 */
return new class extends Migration
{
    /**
     * Creates the actor_frames table.
     */
    public function up(): void
    {
        Schema::create('actor_frames', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64);
            $table->integer('depth');
            $table->string('type', 120);
            $table->json('data');
            $table->timestampsTz();
            $table->unique(['actor_id', 'depth']);
        });
    }
};
