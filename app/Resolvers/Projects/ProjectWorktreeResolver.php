<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Agents\Models\Agent;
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
     * The most worktrees one page of the Projects page shows.
     */
    private const int PAGE_SIZE_LIMIT = 20;

    private const int REMOVAL_SWEEP_LIMIT = 20;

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
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->whereKey($treeId)
            ->removing()
            ->forOperation($operationId));
    }

    /**
     * One page of the project's worktrees, newest first, with their agents loaded.
     *
     * @return ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>>
     */
    public static function pageOfProject(string $projectId, int $page): self
    {
        return new self(static fn (JournalBuilder $query) => self::readPageOfProject($query, $projectId, $page));
    }

    /**
     * @param  JournalBuilder<ProjectWorktree>  $query
     * @return LengthAwarePaginator<int, ProjectWorktree>
     */
    private static function readPageOfProject(JournalBuilder $query, string $projectId, int $page): LengthAwarePaginator
    {
        $query = $query->inProject($projectId)->with('agent')->newestFirst();
        $total = $query->count();
        $last = max(1, (int) ceil($total / self::PAGE_SIZE_LIMIT));

        return $query->paginate(self::PAGE_SIZE_LIMIT, page: min($page, $last), total: $total);
    }

    /**
     * Whether the project still keeps a checkout of an agent on disk.
     *
     * @return ProjectWorktreeResolver<bool>
     */
    public static function hasRetainedIn(string $projectId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHasRetainedIn($query, $projectId));
    }

    /**
     * @param  JournalBuilder<ProjectWorktree>  $query
     */
    private static function readHasRetainedIn(JournalBuilder $query, string $projectId): bool
    {
        return $query->inProject($projectId)->retained()->exists();
    }

    /**
     * The worktrees waiting to be removed, at most one sweep's worth.
     *
     * @return ProjectWorktreeResolver<list<ProjectWorktree>>
     */
    public static function pendingRemovals(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readPendingRemovals($query));
    }

    /**
     * @param  JournalBuilder<ProjectWorktree>  $query
     * @return list<ProjectWorktree>
     */
    private static function readPendingRemovals(JournalBuilder $query): array
    {
        $pending = $query->removing()->limit(self::REMOVAL_SWEEP_LIMIT)->get();

        return array_values($pending->all());
    }
}
