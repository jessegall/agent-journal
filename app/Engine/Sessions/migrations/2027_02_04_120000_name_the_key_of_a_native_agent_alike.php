<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives the key of an agent a driver runs itself the name it has on the agent and its run.
     */
    public function up(): void
    {
        foreach (['driver_run_hook_calls', 'driver_run_file_changes', 'processes'] as $name) {
            Schema::table($name, static function (Blueprint $table): void {
                $table->renameColumn('native_subagent_key', 'native_key');
            });
        }

        Schema::table('driver_run_hook_calls', static function (Blueprint $table): void {
            $table->renameColumn('dispatched_subagent_key', 'dispatched_native_key');
        });
    }
};
