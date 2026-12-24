<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which agent called which action of an integration, in which chat, when and what came of it, never what was sent or
 * answered; and since when a service refuses the saved sign-in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_calls', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->constrained('integration_accounts')->cascadeOnDelete();

            $table->string('actor_id', 64);
            $table->string('inbox_id', 26)->nullable();
            $table->string('action');
            $table->string('outcome', 16);
            $table->timestampTz('created_at');

            $table->index(['account_id', 'id']);
        });

        Schema::table('integration_accounts', function (Blueprint $table): void {
            $table->timestampTz('sign_in_refused_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('integration_accounts', function (Blueprint $table): void {
            $table->dropColumn('sign_in_refused_at');
        });

        Schema::dropIfExists('integration_calls');
    }
};
