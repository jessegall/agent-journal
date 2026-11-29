<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_accounts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('owner_type', 32);
            $table->string('owner_id', 64);
            $table->foreignUlid('application_id')->constrained('integration_applications')->restrictOnDelete();
            $table->foreignUlid('external_authorization_id')->constrained('external_authorizations')->restrictOnDelete();
            $table->string('subject_id', 255);
            $table->string('tenant_key', 255)->default('');
            $table->string('label', 255);
            $table->json('grants');
            $table->string('status', 32)->index();
            $table->unsignedInteger('generation');
            $table->string('secret_ref', 128)->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->string('refresh_claim', 64)->nullable();
            $table->timestampTz('claim_deadline')->nullable();
            $table->string('reason', 500)->nullable();
            $table->timestampsTz();
            $table->unique(['owner_type', 'owner_id', 'application_id', 'tenant_key', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_accounts');
    }
};
