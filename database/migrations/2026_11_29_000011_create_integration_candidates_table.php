<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_candidates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // The grant one exchange may return, reserved before the provider is called, so a crash leaves it to clean up.
            $table->foreignUlid('attempt_id')->unique()->constrained('integration_attempts')->restrictOnDelete();
            $table->string('reserved_secret_ref', 128)->unique();
            $table->char('approved_policy_digest', 64);
            $table->string('status', 16)->index();
            // The identity the grant was verified for, shown to the owner before it becomes an account.
            $table->string('subject_id', 255)->nullable();
            $table->string('tenant_key', 255)->nullable();
            $table->string('label', 255)->nullable();
            $table->timestampTz('verified_at')->nullable();
            $table->string('reason', 500)->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_candidates');
    }
};
