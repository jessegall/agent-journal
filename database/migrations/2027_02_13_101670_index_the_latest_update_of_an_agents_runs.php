<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indexes the latest run update shown in the standings of agents.
     */
    public function up(): void
    {
        Schema::table('driver_runs', static function (Blueprint $table): void {
            $table->index(['actor_id', 'updated_at']);
        });
    }

    /**
     * Removes the index on the most recent updates.
     */
    public function down(): void
    {
        Schema::table('driver_runs', static function (Blueprint $table): void {
            $table->dropIndex(['actor_id', 'updated_at']);
        });
    }
};
