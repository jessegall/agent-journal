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
            $table->string('actor_type', 16);
            $table->string('actor_id');
            $table->string('provider', 32);
            $table->string('remote_id', 64);
            $table->string('login');
            $table->string('source', 32);
            $table->unsignedInteger('authorization_epoch');
            $table->string('credential_ref', 120);
            $table->timestampsTz();

            $table->unique(['actor_type', 'actor_id', 'provider']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_accounts');
    }
};
