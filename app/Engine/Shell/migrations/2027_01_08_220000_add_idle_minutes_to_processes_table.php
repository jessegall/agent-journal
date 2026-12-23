<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A process that was stopped because it did nothing keeps for how many minutes it did nothing.
 */
return new class extends Migration
{
    /**
     * Adds the column.
     */
    public function up(): void
    {
        Schema::table('processes', function (Blueprint $table): void {
            $table->integer('idle_minutes')->nullable();
        });
    }
};
