<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the account_logins table: one provider login an actor runs to connect an account.
     */
    public function up(): void
    {
        Schema::create('account_logins', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('actor_id', 64);
            $table->string('provider', 16);
            $table->string('label', 120);
            $table->string('status', 16);

            $table->text('challenge_url')->nullable();
            $table->string('challenge_code', 32)->nullable();
            $table->text('failure')->nullable();
            $table->timestampsTz();
        });
    }
};
