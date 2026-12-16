<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The key of the driver a run runs on, so the journal queries that driver's file watcher about its hook calls.
 */
return new class extends Migration
{
    /**
     * Adds the driver column to the driver_runs table.
     */
    public function up(): void
    {
        Schema::table('driver_runs', function (Blueprint $table): void {
            $table->string('driver', 64)->default('');
        });
    }
};
