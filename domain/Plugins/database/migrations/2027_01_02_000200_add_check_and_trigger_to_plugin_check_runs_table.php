<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds which check of its release a run ran, empty for a manual run of the whole release, and what started it: a
     * person or agent by hand, or an agent's edits. A run started before was started by hand.
     */
    public function up(): void
    {
        Schema::table('plugin_check_runs', function (Blueprint $table): void {
            $table->string('check_key', 64)->default('');
            $table->string('trigger', 16)->default('manual');

            $table->index(['plugin_id', 'project_id', 'checkout_id', 'check_key', 'state']);
        });
    }
};
