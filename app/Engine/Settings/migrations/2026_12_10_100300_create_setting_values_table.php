<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The value a person gave a setting; a setting without one answers its declared default.
 */
return new class extends Migration
{
    /**
     * Creates the setting_values table.
     */
    public function up(): void
    {
        Schema::create('setting_values', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('key', 120)->unique();
            $table->json('value');
            $table->timestampsTz();
        });
    }
};
