<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps which files were not committed when a check took its copy.
     */
    public function up(): void
    {
        Schema::table('plugin_check_runs', static function (Blueprint $table): void {
            $table->json('snapshot_dirty')->nullable();
        });
    }

    /**
     * Drops what was kept of them.
     */
    public function down(): void
    {
        Schema::table('plugin_check_runs', static function (Blueprint $table): void {
            $table->dropColumn('snapshot_dirty');
        });
    }
};
