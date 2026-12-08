<?php

declare(strict_types=1);

namespace App\Resolvers\Projects;

use App\Projects\Dtos\Support\ProjectAgentSelection;
use App\Projects\Models\ProjectWorktree;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The agent's worktree of the project, locked for a change, once it is reserved.
 *
 * @extends AbstractResolver<Option<ProjectWorktree>>
 */
final class LockedAgentWorktreeResolver extends AbstractResolver
{
    /**
     * @param  ProjectWorktreeResolver<Option<ProjectWorktree>>  $worktree
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Scoped(ProjectWorktreeResolver::OF_AGENT_IN)]
        private readonly ProjectWorktreeResolver $worktree,

    ) {}

    /**
     * The resolver of the agent's worktree in the project.
     */
    public static function of(string $projectId, string $agentId): self
    {
        $selection = new ProjectAgentSelection($projectId, $agentId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<ProjectWorktree>
     */
    protected function resolveValue(): Option
    {
        return $this->worktree->resolve();
    }
}
