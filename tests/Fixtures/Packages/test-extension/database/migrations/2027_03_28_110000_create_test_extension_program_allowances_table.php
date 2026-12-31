<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who last switched on that the extension may add programs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_extension_program_allowances', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('actor_id', 64);

            $table->timestampsTz();
        });
    }
};
