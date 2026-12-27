<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * How far an import came stands with the work of its project alone. The columns stay for one release, as the version that
 * still runs during an update writes them.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('drop index if exists repository_imports_one_per_commit');

        Schema::table('repository_imports', static function (Blueprint $table): void {
            $table->string('status', 16)->default('waiting')->change();
            $table->index(['account_id', 'repository', 'branch', 'commit'], 'repository_imports_commit_index');
            $table->index('fill_operation_id');
        });
    }

    public function down(): void
    {
        Schema::table('repository_imports', static function (Blueprint $table): void {
            $table->dropIndex(['fill_operation_id']);
            $table->dropIndex('repository_imports_commit_index');
        });
    }
};
