<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The services that can lead other journals to this one, each with what it is opened with and how it is now.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_tunnels', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('provider', 16)->unique();
            $table->string('name', 40);
            $table->string('server', 200)->nullable();
            $table->string('key_reference')->nullable();

            $table->boolean('is_chosen')->default(false);

            $table->string('state', 16);
            $table->string('address')->nullable();

            $table->boolean('is_address_kept')->default(false);
            $table->timestampTz('changed_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_tunnels');
    }
};
