<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Agents\Models\Agent;
use App\Projects\Models\ProjectWorktree;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProjectWorktree records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProjectWorktree>
 *
 * @method ProjectWorktreeResolver one(string $id)
 * @method ProjectWorktreeResolver option(string $id)
 * @method ProjectWorktreeResolver collection(string ...$ids)
 * @method ProjectWorktreeResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forAgentIn(string $projectId, string $agentId)
 * @method ScopedRecordSelection removingByOperation(string $treeId, string $operationId)
 * @method ProjectWorktreeResolver pageForProject(string $projectId, int $page)
 * @method ProjectWorktreeResolver hasRetainedIn(string $projectId)
 * @method ProjectWorktreeResolver pendingRemovals()
 */
class ProjectWorktreeResolver extends ModelResolver
{
    /**
     * @return class-string<ProjectWorktree>
     */
    public static function modelClass(): string
    {
        return ProjectWorktree::class;
    }

    /**
     * The most worktrees one page of the Projects page shows.
     */
    private const int PAGE_SIZE_LIMIT = 20;

    private const int REMOVAL_SWEEP_LIMIT = 20;

    /**
     * The agent's worktree of the project, once it is reserved.
     *
     * @return ScopedRecordSelection<ProjectWorktree>
     */
    protected static function scopeForAgentIn(string $projectId, string $agentId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgentIn($projectId, $agentId));
    }

    /**
     * The ProjectWorktree records named removal.
     *
     * @return ScopedRecordSelection<ProjectWorktree>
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
