<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the journal's key and the order key: where each secret half is sealed, the digest of the one and the public half
 * of the other. There is one row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machine_keys', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('journal_key_reference');
            $table->string('journal_key_digest', 64);
            $table->string('order_key_reference');
            $table->string('order_key', 64);

            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machine_keys');
    }
};
