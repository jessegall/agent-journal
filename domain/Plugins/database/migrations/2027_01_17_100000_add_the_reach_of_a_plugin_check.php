<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every check until now could read the whole project.
     */
    public function up(): void
    {
        Schema::table('plugin_check_runs', static function (Blueprint $table): void {
            $table->string('reach', 16)->default('project');
        });

        Schema::table('project_plugins', static function (Blueprint $table): void {
            $table->string('whole_checks', 16)->default('weekly');
        });
    }

    public function down(): void
    {
        Schema::table('plugin_check_runs', static fn (Blueprint $table) => $table->dropColumn('reach'));
        Schema::table('project_plugins', static fn (Blueprint $table) => $table->dropColumn('whole_checks'));
    }
};
