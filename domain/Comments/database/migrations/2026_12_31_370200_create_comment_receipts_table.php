<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps when each agent was told of a comment and when it first read it.
     */
    public function up(): void
    {
        Schema::create('comment_receipts', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('comment_id')->constrained('comments')->cascadeOnDelete();
            $table->string('actor_id', 64);
            $table->timestampTz('told_at');
            $table->timestampTz('first_read_at')->nullable();
            $table->timestampsTz();
            $table->unique(['comment_id', 'actor_id']);
        });
    }
};
