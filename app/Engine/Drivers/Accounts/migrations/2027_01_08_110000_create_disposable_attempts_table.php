<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates each try for the answer of a disposable agent, kept before its container starts, so a question that is
     * asked again never buys the same answer twice and its tokens are counted once.
     */
    public function up(): void
    {
        Schema::create('disposable_attempts', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('request_key', 100);
            $table->unsignedSmallInteger('position');
            $table->foreignUlid('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('failure', 40)->nullable();
            $table->unsignedBigInteger('used_tokens')->nullable();
            $table->timestampTz('ended_at')->nullable();
            $table->timestampTz('counted_at')->nullable();

            $table->timestampTz('created_at')->index();

            $table->unique(['request_key', 'position']);
            $table->unique(['request_key', 'account_id']);
        });
    }
};
