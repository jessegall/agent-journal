<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the table of the actors: everyone who acts, named by its id.
     */
    public function up(): void
    {
        Schema::create('actors', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->timestampsTz();
        });
    }
};
