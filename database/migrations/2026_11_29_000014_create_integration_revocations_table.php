<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_revocations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->constrained('integration_accounts')->restrictOnDelete();
            $table->foreignUlid('application_id')->constrained('integration_applications')->restrictOnDelete();
            // One revocation per sealed bundle: a bundle is revoked once, whichever fence queued it.
            $table->string('secret_ref', 128)->unique();
            $table->unsignedInteger('generation');
            $table->char('approved_policy_digest', 64);
            $table->string('status', 16)->index();
            $table->unsignedInteger('tries')->default(0);
            $table->timestampTz('due_at')->index();
            $table->string('reason', 500)->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_revocations');
    }
};
