<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Models\ProjectWorktree;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The worktrees waiting to be removed, oldest first, at most one sweep's worth.
 *
 * @extends AbstractResolver<list<ProjectWorktree>>
 */
final class RemovingWorktreeResolver extends AbstractResolver
{
    /**
     * @param  ProjectWorktreeResolver<Collection<int, ProjectWorktree>>  $worktrees
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(ProjectWorktreeResolver::REMOVING_BATCH)]
        private readonly ProjectWorktreeResolver $worktrees,

    ) {}

    /**
     * The resolver of the next sweep's worktrees.
     */
    public static function now(): self
    {
        return ResolverFactory::build(self::class, ResolverContext::of([]));
    }

    /**
     * @return list<ProjectWorktree>
     */
    protected function resolveValue(): array
    {
        return array_values($this->worktrees->resolve()->all());
    }
}
