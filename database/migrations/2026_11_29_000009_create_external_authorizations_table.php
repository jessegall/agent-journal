<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_authorizations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // One remote grant family: its issuer, the OAuth client and the immutable subject; the tenant only where the
            // provider keeps grants apart by tenant, and empty otherwise.
            $table->string('issuer', 2048);
            $table->string('oauth_client_id', 255);
            $table->string('subject_id', 255);
            $table->string('tenant_key', 255)->default('');
            $table->string('owner_type', 32);
            $table->string('owner_id', 64);
            $table->timestampTz('revocation_barrier_at')->nullable();
            $table->timestampsTz();
            $table->unique(['issuer', 'oauth_client_id', 'subject_id', 'tenant_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_authorizations');
    }
};
