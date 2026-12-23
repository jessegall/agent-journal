<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A process keeps whether it is short, and since when a review of it waits for a reply of its agent.
 */
return new class extends Migration
{
    /**
     * Adds the columns.
     */
    public function up(): void
    {
        Schema::table('processes', function (Blueprint $table): void {
            $table->boolean('is_short')->default(false);

            $table->timestampTz('without_reply_since')->nullable();
        });
    }
};
