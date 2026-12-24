<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A process may run work of the journal itself, such as the check of a plugin: it then has no run, and names the record
 * it works on and what it is shown with. The driver goes, as the run of a process says it.
 */
return new class extends Migration
{
    /**
     * Lets a process be without a run, and adds the columns.
     */
    public function up(): void
    {
        Schema::table('processes', function (Blueprint $table): void {
            $table->string('run_id', 26)->nullable()->change();

            $table->string('journal_work', 80)->nullable()->unique();
            $table->string('work_subject')->nullable();

            $table->dropColumn('driver');
        });
    }

    /**
     * Removes the processes without a run with the columns, and gives the others the driver of their run again.
     */
    public function down(): void
    {
        DB::table('processes')->whereNull('run_id')->delete();

        Schema::table('processes', function (Blueprint $table): void {
            $table->dropColumn(['journal_work', 'work_subject']);

            $table->string('driver')->nullable();
        });

        DB::statement('update processes set driver = driver_runs.driver from driver_runs where driver_runs.id = processes.run_id');
        DB::table('processes')->whereNull('driver')->delete();

        Schema::table('processes', function (Blueprint $table): void {
            $table->string('run_id', 26)->nullable(false)->change();
            $table->string('driver')->nullable(false)->change();
        });
    }
};
