<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A process keeps when a review of it was last requested from its agent and when the agent last replied, and a command
 * its driver moved to the background when its end was requested and when that failed.
 */
return new class extends Migration
{
    /**
     * Adds the columns.
     */
    public function up(): void
    {
        Schema::table('processes', function (Blueprint $table): void {
            $table->timestampTz('asked_at')->nullable();
            $table->timestampTz('kept_at')->nullable();
            $table->timestampTz('stop_requested_at')->nullable();
            $table->timestampTz('stop_failed_at')->nullable();
        });
    }
};
