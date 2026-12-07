<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A wait passed over is skipped: its columns and its history change say so, as the command that does it does.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_dependencies', function (Blueprint $table) {
            $table->renameColumn('waived_at', 'skipped_at');
            $table->renameColumn('waived_by_type', 'skipped_by_type');
            $table->renameColumn('waived_by_id', 'skipped_by_id');
            $table->renameColumn('waive_reason', 'skip_reason');
        });

        DB::table('task_dependency_history')->where('change', 'waived')->update(['change' => 'skipped']);
    }

    public function down(): void
    {
        DB::table('task_dependency_history')->where('change', 'skipped')->update(['change' => 'waived']);

        Schema::table('task_dependencies', function (Blueprint $table) {
            $table->renameColumn('skipped_at', 'waived_at');
            $table->renameColumn('skipped_by_type', 'waived_by_type');
            $table->renameColumn('skipped_by_id', 'waived_by_id');
            $table->renameColumn('skip_reason', 'waive_reason');
        });
    }
};
