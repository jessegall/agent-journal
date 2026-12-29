<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A process keeps when its agent last looked at it, so a review reads that in place of the agent's tool calls.
 */
return new class extends Migration
{
    /**
     * Adds the column.
     */
    public function up(): void
    {
        Schema::table('processes', function (Blueprint $table): void {
            $table->timestampTz('looked_at')->nullable();
        });
    }
};
