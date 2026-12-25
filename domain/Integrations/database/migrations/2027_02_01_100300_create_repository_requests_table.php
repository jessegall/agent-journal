<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the user of an account is asked for a chat: the repositories an agent was refused there, or those another user
 * wants its agents to reach with that account, each with its answer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repository_requests', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('inbox_id')->constrained('inboxes')->cascadeOnDelete();
            $table->foreignUlid('account_id')->constrained('integration_accounts')->cascadeOnDelete();
            $table->ulid('actor_id');
            $table->boolean('is_for_others');
            $table->jsonb('repositories');
            $table->timestampTz('ended_at')->nullable();
            $table->timestampsTz();

            $table->index(['account_id', 'inbox_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repository_requests');
    }
};
