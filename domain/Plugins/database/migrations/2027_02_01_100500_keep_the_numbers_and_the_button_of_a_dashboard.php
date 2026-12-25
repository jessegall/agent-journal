<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A dashboard keeps its numbers over time, and how the button of it went that was pressed last.
 */
return new class extends Migration
{
    /**
     * Adds the columns.
     */
    public function up(): void
    {
        Schema::table('plugin_dashboards', static function (Blueprint $table): void {
            $table->jsonb('kept_numbers')->default('{}');
            $table->jsonb('pressed_button')->nullable();
        });
    }

    /**
     * Drops them.
     */
    public function down(): void
    {
        Schema::table('plugin_dashboards', static function (Blueprint $table): void {
            $table->dropColumn(['kept_numbers', 'pressed_button']);
        });
    }
};
