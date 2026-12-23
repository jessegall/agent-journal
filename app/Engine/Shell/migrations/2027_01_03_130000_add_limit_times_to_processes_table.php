<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A command its driver moved to the background keeps when its agent was asked whether it is still needed, when the
 * agent said so, when it was asked to end and when that failed.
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
