<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Deletes what plugins kept of projects that are gone. From now on it goes with the project.
 */
return new class extends Migration
{
    /**
     * The tables whose rows belong to one project.
     */
    private const array TABLES = ['plugin_finding_tasks', 'plugin_check_runs', 'project_plugins'];

    /**
     * Deletes the rows without a project.
     */
    public function up(): void
    {
        foreach (self::TABLES as $name) {
            $ofProject = static fn (Builder $project): Builder => $project->from('projects')
                ->whereColumn('projects.id', "{$name}.project_id");

            DB::table($name)->whereNotExists($ofProject)->delete();
        }
    }
};
