<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A file change may be identified by the shell call that produced it.
 */
return new class extends Migration
{
    /**
     * Gives new reports an identity while retaining earlier file edits.
     */
    public function up(): void
    {
        Schema::table('driver_run_file_changes', function (Blueprint $table): void {
            $table->string('call_path_key', 64)->nullable();

            $table->unique(['driver_run_id', 'call_path_key']);
        });
    }

    /**
     * Removes the identity without removing any file change.
     */
    public function down(): void
    {
        Schema::table('driver_run_file_changes', function (Blueprint $table): void {
            $table->dropUnique(['driver_run_id', 'call_path_key']);

            $table->dropColumn('call_path_key');
        });
    }
};
