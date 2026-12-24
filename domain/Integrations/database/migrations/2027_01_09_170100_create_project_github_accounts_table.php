<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The GitHub account each project fetches and pushes its repository with. The account is empty once it was disconnected,
 * so the project can say so.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_github_accounts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('project_id')->unique();
            $table->foreignUlid('account_id')->nullable()->constrained('integration_accounts')->nullOnDelete();
            $table->string('repository', 200);
            $table->timestampsTz();
        });

        // Each project keeps the account its files came in with, or it was published with, whichever was last.
        DB::statement(<<<'SQL'
            insert into project_github_accounts (id, project_id, account_id, repository, created_at, updated_at)
            select distinct on (project_id) id, project_id, account_id, repository, created_at, created_at
            from (
                select id, project_id, account_id, repository, created_at
                from repository_imports
                where project_id is not null
                union all
                select id, project_id, account_id, repository, created_at
                from repository_publications
                where repository is not null
            ) as origins
            order by project_id, id desc
            SQL);
    }
};
