<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps from whom to whom a record went, so its page can still name who made it.
     */
    public function up(): void
    {
        Schema::create('record_transfers', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('actor_id', 64);
            $table->string('record_type', 32);
            $table->string('record_id', 26);
            $table->string('giver_actor_id', 64);
            $table->string('receiver_actor_id', 64);

            $table->timestampsTz();
            $table->index(['record_type', 'record_id', 'created_at']);
        });
    }
};
