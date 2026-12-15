<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the table of the domains a user switched on or off, by their class.
     */
    public function up(): void
    {
        Schema::create('domain_switches', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('domain', 255)->unique();
            $table->boolean('is_on');

            $table->timestampsTz();
        });
    }
};
