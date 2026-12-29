<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the program versions the journal has fetched and the digests it verified.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machine_programs', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('version', 32)->unique();
            $table->string('list_digest', 64)->nullable();
            $table->jsonb('digests')->default('{}');
            $table->string('state', 16);
            $table->string('reason', 32)->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machine_programs');
    }
};
