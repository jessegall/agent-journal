<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A provider login the journal holds, named by the folder it lies in.
 */
return new class extends Migration
{
    /**
     * Creates the accounts table.
     */
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('provider', 16);
            $table->string('label', 120);

            $table->timestampsTz();
        });
    }
};
