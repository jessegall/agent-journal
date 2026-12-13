<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps the pieces of instructions a user writes for every agent.
     */
    public function up(): void
    {
        Schema::create('user_instructions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('name', 120);
            $table->text('body');
            $table->string('text_digest', 64)->nullable();
            $table->ulid('text_actor_id')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->timestampsTz();
        });
    }
};
