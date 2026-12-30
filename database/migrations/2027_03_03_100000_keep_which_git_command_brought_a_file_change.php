<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps which Git command brought a changed file in, so the list can show what one command moved as one line.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('driver_run_file_changes', function (Blueprint $table): void {
            $table->string('git_move_type', 32)->nullable();
            $table->string('git_move_call', 128)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('driver_run_file_changes', function (Blueprint $table): void {
            $table->dropColumn(['git_move_type', 'git_move_call']);
        });
    }
};
