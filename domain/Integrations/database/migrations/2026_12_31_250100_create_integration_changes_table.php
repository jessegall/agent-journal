<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The requests agents prepared that wait for, or got, the decision of the owner of the integration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_changes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->constrained('integration_accounts')->cascadeOnDelete();

            $table->string('actor_id', 64)->index();
            $table->string('inbox_id', 26)->nullable();
            $table->string('title', 160);

            $table->text('action');
            $table->jsonb('request');
            $table->string('status', 16)->index();
            $table->text('output')->nullable();
            $table->timestampTz('expires_at');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_changes');
    }
};
