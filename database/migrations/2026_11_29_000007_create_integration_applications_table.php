<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_applications', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // The owner's registration at one module and instance, or an operator's shared registration.
            $table->string('registration_key', 255)->unique();
            $table->string('owner_type', 32)->nullable();
            $table->string('owner_id', 64)->nullable();
            $table->string('provider', 64);
            $table->string('canonical_base', 2048);
            $table->string('issuer', 2048);
            $table->string('callback_origin', 2048);
            $table->string('external_app_id', 255)->nullable();
            $table->string('oauth_client_id', 255)->nullable();
            $table->char('approved_policy_digest', 64);
            $table->foreign('approved_policy_digest')->references('policy_digest')->on('integration_policy_approvals')->restrictOnDelete();
            $table->string('slug', 255)->nullable();
            $table->string('secret_ref', 128)->nullable();
            $table->unsignedInteger('configuration_version')->default(1);
            $table->string('status', 16);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_applications');
    }
};
