<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A process keeps when its container was replaced, so it can be held for the new one.
 */
return new class extends Migration
{
    /**
     * Adds the column.
     */
    public function up(): void
    {
        Schema::table('processes', function (Blueprint $table): void {
            $table->timestampTz('replaced_at')->nullable();
        });
    }
};
