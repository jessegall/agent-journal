<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A plugin leaves folders of a project out, knows whether it looked for them, and keeps the names of the files it read.
 */
return new class extends Migration
{
    /**
     * Adds the columns and the table; paths a user set before count as set folders.
     */
    public function up(): void
    {
        Schema::table('project_plugins', static function (Blueprint $table): void {
            $table->jsonb('left_out_paths')->default('[]');
            $table->timestampTz('folders_set_at')->nullable();
        });

        DB::table('project_plugins')
            ->whereJsonLength('eligible_paths', '>', 0)
            ->update(['folders_set_at' => DB::raw('updated_at')]);

        Schema::create('plugin_file_lists', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('plugin_id')->constrained('plugins')->cascadeOnDelete();
            $table->foreignUlid('project_plugin_id')->unique()->constrained('project_plugins')->cascadeOnDelete();
            $table->text('packed_paths');
            $table->timestampsTz();

            $table->index('plugin_id');
        });
    }

    /**
     * Drops them.
     */
    public function down(): void
    {
        Schema::dropIfExists('plugin_file_lists');

        Schema::table('project_plugins', static function (Blueprint $table): void {
            $table->dropColumn(['left_out_paths', 'folders_set_at']);
        });
    }
};
