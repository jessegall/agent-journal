<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ties what is kept of a project and GitHub to the project, so it goes when the project is deleted, and deletes that of
 * projects that are gone.
 */
return new class extends Migration
{
    /**
     * The tables whose rows belong to one project.
     */
    private const array TABLES = ['project_github_accounts', 'repository_imports', 'repository_publications'];

    /**
     * Deletes the rows of projects that are gone, and ties each other row to its project.
     */
    public function up(): void
    {
        foreach (self::TABLES as $name) {
            $ofProject = static fn (Builder $project): Builder => $project->from('projects')
                ->whereColumn('projects.id', "{$name}.project_id");

            DB::table($name)->whereNotNull('project_id')->whereNotExists($ofProject)->delete();

            Schema::table($name, static function (Blueprint $table): void {
                $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            });
        }
    }
};
