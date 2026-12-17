<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A process keeps the driver of its run, which says where the process runs.
 */
return new class extends Migration
{
    /**
     * Adds the column and fills it from each process's run.
     */
    public function up(): void
    {
        Schema::table('processes', function (Blueprint $table): void {
            $table->string('driver')->nullable();
        });

        DB::statement('update processes set driver = driver_runs.driver from driver_runs where driver_runs.id = processes.run_id');
        DB::statement('delete from processes where driver is null');

        Schema::table('processes', function (Blueprint $table): void {
            $table->string('driver')->nullable(false)->change();
        });
    }
};
