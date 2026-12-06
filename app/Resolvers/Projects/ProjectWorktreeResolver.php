<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Models\ProjectWorktree;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Projects\Generated\ProjectWorktreeResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProjectWorktree records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProjectWorktreeResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ProjectWorktree>
 *
 * @method static ScopedRecords<ProjectWorktree, ProjectWorktreeResolver<ProjectWorktree> & RecordResolver<ProjectWorktree>, ProjectWorktreeResolver<Option<ProjectWorktree>> & OptionResolver<ProjectWorktree>, ProjectWorktreeResolver<Collection<int, ProjectWorktree>> & CollectionResolver<ProjectWorktree>, ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>> & PaginatorResolver<ProjectWorktree>> all(string $id)
 * @method static ScopedRecords<ProjectWorktree, ProjectWorktreeResolver<ProjectWorktree> & RecordResolver<ProjectWorktree>, ProjectWorktreeResolver<Option<ProjectWorktree>> & OptionResolver<ProjectWorktree>, ProjectWorktreeResolver<Collection<int, ProjectWorktree>> & CollectionResolver<ProjectWorktree>, ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>> & PaginatorResolver<ProjectWorktree>> ofAgentIn(string $projectId, string $agentId)
 * @method static ScopedRecords<ProjectWorktree, ProjectWorktreeResolver<ProjectWorktree> & RecordResolver<ProjectWorktree>, ProjectWorktreeResolver<Option<ProjectWorktree>> & OptionResolver<ProjectWorktree>, ProjectWorktreeResolver<Collection<int, ProjectWorktree>> & CollectionResolver<ProjectWorktree>, ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>> & PaginatorResolver<ProjectWorktree>> removal(string $treeId, string $operationId)
 */
class ProjectWorktreeResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ProjectWorktreeResolverMakers<T>
     */
    use ProjectWorktreeResolverMakers;

    /**
     * The worktree under its id, locked for the change.
     *
     * @return ScopedRecords<ProjectWorktree, ProjectWorktreeResolver<ProjectWorktree> & RecordResolver<ProjectWorktree>, ProjectWorktreeResolver<Option<ProjectWorktree>> & OptionResolver<ProjectWorktree>, ProjectWorktreeResolver<Collection<int, ProjectWorktree>> & CollectionResolver<ProjectWorktree>, ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>> & PaginatorResolver<ProjectWorktree>>
     */
    protected static function scopeAll(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id));
    }

    /**
     * The agent's worktree of the project, once it is reserved.
     *
     * @return ScopedRecords<ProjectWorktree, ProjectWorktreeResolver<ProjectWorktree> & RecordResolver<ProjectWorktree>, ProjectWorktreeResolver<Option<ProjectWorktree>> & OptionResolver<ProjectWorktree>, ProjectWorktreeResolver<Collection<int, ProjectWorktree>> & CollectionResolver<ProjectWorktree>, ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>> & PaginatorResolver<ProjectWorktree>>
     */
    protected static function scopeOfAgentIn(string $projectId, string $agentId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgentIn($projectId, $agentId));
    }

    /**
     * The ProjectWorktree records named removal.
     *
     * @return ScopedRecords<ProjectWorktree, ProjectWorktreeResolver<ProjectWorktree> & RecordResolver<ProjectWorktree>, ProjectWorktreeResolver<Option<ProjectWorktree>> & OptionResolver<ProjectWorktree>, ProjectWorktreeResolver<Collection<int, ProjectWorktree>> & CollectionResolver<ProjectWorktree>, ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>> & PaginatorResolver<ProjectWorktree>>
     */
    protected static function scopeRemoval(string $treeId, string $operationId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($treeId)->removing()->forOperation($operationId));
    }
}
