<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Keeps one import per branch and commit of a repository, so two branches at the same commit are two imports.
     */
    public function up(): void
    {
        DB::statement('drop index repository_imports_one_per_commit');
        DB::statement("create unique index repository_imports_one_per_commit on repository_imports (account_id, repository, branch, commit) where status <> 'failed'");
    }
};
