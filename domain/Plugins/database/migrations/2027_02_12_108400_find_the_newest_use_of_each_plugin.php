<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Finds the project that switched a plugin on last, for each plugin that is on somewhere.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_plugins', static function (Blueprint $table): void {
            $table->index(['state', 'plugin_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::table('project_plugins', static function (Blueprint $table): void {
            $table->dropIndex(['state', 'plugin_id', 'updated_at']);
        });
    }
};
