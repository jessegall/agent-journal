<?php

declare(strict_types=1);

namespace App\Projects\Commands\RemoveProjectWorktree;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\Project;
use App\Projects\Project\ProjectWorktreeService;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

final readonly class RemoveProjectWorktreeHandler implements CommandHandler
{
    /**
     * @param  ProjectResolver<Project>  $project
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private ProjectResolver $project,

        // ----------[ Dependencies ]----------

        private ProjectWorktreeService $worktrees,

    ) {}

    public function handle(RemoveProjectWorktreeCommand $command): void
    {
        $tree = $this->project->resolve()->getProjectWorktree($command->worktreeId);

        $this->worktrees->remove($tree);
    }
}
