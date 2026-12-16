<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps that a stop was requested of a run, so a page opened meanwhile shows that it is stopping.
 */
return new class extends Migration
{
    /**
     * Adds the mark, off for the runs there are.
     */
    public function up(): void
    {
        Schema::table('driver_runs', function (Blueprint $table): void {
            $table->boolean('is_stop_requested')->default(false);
        });
    }
};
