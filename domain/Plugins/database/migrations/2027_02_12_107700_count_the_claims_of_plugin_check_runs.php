<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps how often a worker took the run, so one no worker ends is given up.
     */
    public function up(): void
    {
        Schema::table('plugin_check_runs', function (Blueprint $table): void {
            $table->unsignedInteger('claims')->default(0);
        });
    }
};
