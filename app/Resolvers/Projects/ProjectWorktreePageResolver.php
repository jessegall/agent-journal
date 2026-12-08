<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Dtos\Support\ProjectPageSelection;
use App\Projects\Models\ProjectWorktree;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Paged;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\PageScope;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * One page of the project's worktrees, newest first, with their agents, never past the last page.
 *
 * @extends AbstractResolver<LengthAwarePaginator<int, ProjectWorktree>>
 */
final class ProjectWorktreePageResolver extends AbstractResolver
{
    /**
     * The most worktrees one page of a project's list shows.
     */
    public const int PAGE_SIZE = 20;

    /**
     * @param  ProjectWorktreeResolver<LengthAwarePaginator<int, ProjectWorktree>>  $worktrees
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Paged, Scoped(ProjectWorktreeResolver::LISTING_IN), Scoped(new PageScope('page'))]
        private readonly ProjectWorktreeResolver $worktrees,

    ) {}

    /**
     * The resolver of this page of the project's worktrees.
     */
    public static function of(string $projectId, int $number): self
    {
        $page = new RecordPage($number, self::PAGE_SIZE);
        $selection = new ProjectPageSelection($projectId, $page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return LengthAwarePaginator<int, ProjectWorktree>
     */
    protected function resolveValue(): LengthAwarePaginator
    {
        return $this->worktrees->resolve();
    }
}
