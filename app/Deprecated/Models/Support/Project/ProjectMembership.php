<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Project;

use App\Agents\Concerns\HasProjectColumn;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Projects\Contracts\CurrentProject;
use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Support\IdList;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use App\Deprecated\Models\Support\Project\ProjectScope;

/**
 * For a model whose every row belongs to one project: a query sees only the rows of the current project selection.
 *
 * @deprecated
 */
trait ProjectMembership
{
    use HasProjectColumn;

    public static function bootProjectMembership(): void
    {
        static::addGlobalScope(new ProjectScope(
            static fn (): ProjectSelection => Container::getInstance()->make(CurrentProject::class)->selection(),
            static::showsGlobalRecords(),
        ));
    }

    /**
     * @param  string|list<string>  ...$ids
     * @return array<string, ProjectOwner>
     */
    public static function projectOwnersAmong(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        return static::query()->acrossProjects()->whereKey($flatIds)->limit(count($flatIds))
            ->get()->mapWithKeys(fn (self $record) => [$record->id => $record->projectOwner()])->all();
    }

    /**
     * Whether rows without a project, the Global ones, show under every selection.
     */
    protected static function showsGlobalRecords(): bool
    {
        return false;
    }

    /**
     * The journal's own read across projects; the only lift of the scope.
     *
     * @param  Builder<static>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function acrossProjects(Builder $query): void
    {
        $query->withoutGlobalScope(ProjectScope::class);
    }

    /**
     * The journal's explicit read of one project's rows, whatever the selection.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function inProject(Builder $query, string $projectId): void
    {
        $query->withoutGlobalScope(ProjectScope::class)->where($query->qualifyColumn('project_id'), $projectId);
    }
}
