<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A run of a profile's script and its recorded steps belong to scripts: script_runs and script_steps.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('profile_runs', 'script_runs');
        Schema::rename('profile_step_results', 'script_steps');

        Schema::table('script_steps', function (Blueprint $table): void {
            $table->renameColumn('profile_run_id', 'script_run_id');
        });
    }
};
