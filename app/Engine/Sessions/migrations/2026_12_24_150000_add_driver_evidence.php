<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the key of the native child a hook call reports, the same for its start and its stop.
     */
    public function up(): void
    {
        Schema::table('driver_run_hook_calls', function (Blueprint $table): void {
            $table->string('native_subagent_key', 64)->nullable();

            $table->index(['driver_run_id', 'native_subagent_key']);
        });
    }
};
