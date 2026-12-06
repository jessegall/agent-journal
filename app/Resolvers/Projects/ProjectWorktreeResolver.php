<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Agents\Models\Agent;
use App\Projects\Models\ProjectWorktree;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Projects\Generated\ProjectWorktreeResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<ProjectWorktree>
 *
 * @method static ProjectWorktreeResolver<ProjectWorktree> & RecordResolver<ProjectWorktree> oneById(string $id)
 * @method static ProjectWorktreeResolver<Option<ProjectWorktree>> & OptionResolver<ProjectWorktree> optionalById(string $id)
 * @method static ProjectWorktreeResolver<Collection<int, ProjectWorktree>> & CollectionResolver<ProjectWorktree> manyById(string ...$ids)
 * @method static ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>> & PaginatorResolver<ProjectWorktree> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ProjectWorktree, ProjectWorktreeResolver<ProjectWorktree> & RecordResolver<ProjectWorktree>, ProjectWorktreeResolver<Option<ProjectWorktree>> & OptionResolver<ProjectWorktree>, ProjectWorktreeResolver<Collection<int, ProjectWorktree>> & CollectionResolver<ProjectWorktree>, ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>> & PaginatorResolver<ProjectWorktree>> forAgentIn(string $projectId, string $agentId)
 * @method static ScopedRecordSelection<ProjectWorktree, ProjectWorktreeResolver<ProjectWorktree> & RecordResolver<ProjectWorktree>, ProjectWorktreeResolver<Option<ProjectWorktree>> & OptionResolver<ProjectWorktree>, ProjectWorktreeResolver<Collection<int, ProjectWorktree>> & CollectionResolver<ProjectWorktree>, ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>> & PaginatorResolver<ProjectWorktree>> removingByOperation(string $treeId, string $operationId)
 * @method static ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>> pageForProject(string $projectId, int $page)
 * @method static ProjectWorktreeResolver<bool> hasRetainedIn(string $projectId)
 * @method static ProjectWorktreeResolver<list<ProjectWorktree>> pendingRemovals()
 */
class ProjectWorktreeResolver extends ModelResolver implements SubjectResolver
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
     * The agent's worktree of the project, once it is reserved.
     *
     * @return ScopedRecordSelection<ProjectWorktree, ProjectWorktreeResolver<ProjectWorktree> & RecordResolver<ProjectWorktree>, ProjectWorktreeResolver<Option<ProjectWorktree>> & OptionResolver<ProjectWorktree>, ProjectWorktreeResolver<Collection<int, ProjectWorktree>> & CollectionResolver<ProjectWorktree>, ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>> & PaginatorResolver<ProjectWorktree>>
     */
    protected static function scopeForAgentIn(string $projectId, string $agentId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgentIn($projectId, $agentId));
    }

    /**
     * The ProjectWorktree records named removal.
     *
     * @return ScopedRecordSelection<ProjectWorktree, ProjectWorktreeResolver<ProjectWorktree> & RecordResolver<ProjectWorktree>, ProjectWorktreeResolver<Option<ProjectWorktree>> & OptionResolver<ProjectWorktree>, ProjectWorktreeResolver<Collection<int, ProjectWorktree>> & CollectionResolver<ProjectWorktree>, ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>> & PaginatorResolver<ProjectWorktree>>
     */
    protected static function scopeRemovingByOperation(string $treeId, string $operationId): ScopedRecordSelection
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
    protected static function scopePageForProject(string $projectId, int $page): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readPageForProject($query, $projectId, $page));
    }

    /**
     * @param  JournalBuilder<ProjectWorktree>  $query
     * @return LengthAwarePaginator<int, ProjectWorktree>
     */
    private static function readPageForProject(JournalBuilder $query, string $projectId, int $page): LengthAwarePaginator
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
    protected static function scopeHasRetainedIn(string $projectId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasRetainedIn($query, $projectId));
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
    protected static function scopePendingRemovals(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readPendingRemovals($query));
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
