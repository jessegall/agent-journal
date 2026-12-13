<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps one import per commit of a repository only among the imports that did not fail, so a failed clone can run again.
     */
    public function up(): void
    {
        Schema::table('repository_imports', function (Blueprint $table): void {
            $table->dropUnique(['account_id', 'repository', 'commit']);
        });

        DB::statement("create unique index repository_imports_one_per_commit on repository_imports (account_id, repository, commit) where status <> 'failed'");
    }
};
