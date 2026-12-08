<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Agents\Models\Agent;
use App\Models\Support\JournalBuilder;
use App\Projects\Models\ProjectWorktree;
use App\Resolvers\Projects\Scopes\ProjectWorktreeResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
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
 */
class ProjectWorktreeResolver extends ModelResolver
{
    use ProjectWorktreeResolverScopes;

    /**
     * @return class-string<ProjectWorktree>
     */
    public static function modelClass(): string
    {
        return ProjectWorktree::class;
    }

    /**
     * The ProjectWorktree of the id; a missing one is refused by name.
     *
     * @return ProjectWorktreeResolver<ProjectWorktree>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ProjectWorktree of the id, or none.
     *
     * @return ProjectWorktreeResolver<Option<ProjectWorktree>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ProjectWorktree of the ids, in key order; a missing one is refused by name.
     *
     * @return ProjectWorktreeResolver<Collection<int, ProjectWorktree>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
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
    public static function forAgentIn(string $projectId, string $agentId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgentIn($projectId, $agentId));
    }

    /**
     * The ProjectWorktree records named removal.
     *
     * @return ScopedRecordSelection<ProjectWorktree>
     */
    public static function removingByOperation(string $treeId, string $operationId): ScopedRecordSelection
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
    public static function pageForProject(string $projectId, int $page): self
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
     * The worktrees waiting to be removed, at most one sweep's worth.
     *
     * @return ProjectWorktreeResolver<list<ProjectWorktree>>
     */
    public static function pendingRemovals(): self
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
