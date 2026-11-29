<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_attempts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('owner_type', 32);
            $table->string('owner_id', 64);
            $table->string('request_id', 128);
            $table->char('request_fingerprint', 64);
            $table->foreignUlid('application_id')->constrained('integration_applications')->restrictOnDelete();
            $table->string('provider', 64);
            $table->string('phase', 32)->index();
            $table->char('state_digest', 64)->nullable()->unique();
            $table->char('browser_digest', 64)->nullable();
            $table->string('verifier_ref', 128)->nullable();
            $table->string('redirect_uri', 2048);
            $table->timestampTz('expires_at')->index();
            $table->string('claim_id', 64)->nullable();
            $table->ulid('result_account_id')->nullable();
            // A reconnect names the account it renews, so another provider account never takes its place.
            $table->ulid('reconnect_account_id')->nullable();
            $table->string('reason', 500)->nullable();
            $table->timestampsTz();
            $table->unique(['owner_type', 'owner_id', 'request_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_attempts');
    }
};
