<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The integrations agents proposed, and the changes to one, that wait for or got the decision of a user.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_proposals', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->nullable()->constrained('integration_accounts')->cascadeOnDelete();

            $table->string('actor_id', 64)->index();
            $table->string('decider_actor_id', 64)->index();
            $table->string('inbox_id', 26);

            $table->unsignedInteger('base_version')->nullable();
            $table->string('name', 80);
            $table->string('reason', 300);
            $table->jsonb('reading');
            $table->string('status', 16)->index();
            $table->timestampTz('expires_at');
            $table->timestampTz('decided_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_proposals');
    }
};
