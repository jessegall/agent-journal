<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the scratch_volumes table: the one lasting volume of each actor without a project.
     */
    public function up(): void
    {
        Schema::create('scratch_volumes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('actor_id')->unique();
            $table->ulid('generation');

            $table->timestampsTz();
        });
    }
};
