<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A process keeps since when it waits for something elsewhere, and the moment its time counts from once it went on.
 */
return new class extends Migration
{
    /**
     * Adds the columns.
     */
    public function up(): void
    {
        Schema::table('processes', function (Blueprint $table): void {
            $table->timestampTz('waiting_since')->nullable();
            $table->timestampTz('counted_from')->nullable();
        });
    }
};
