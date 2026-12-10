<?php

declare(strict_types=1);

namespace App\Projects\Commands\SettleWorktreeRemoval;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

final readonly class SettleWorktreeRemovalHandler implements CommandHandler
{
    /**
     * @param  ProjectResolver<Project>  $project
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private ProjectResolver $project,

    ) {}

    public function handle(SettleWorktreeRemovalCommand $command): void
    {
        $tree = $this->project->resolve()->getProjectWorktree($command->treeId);

        $tree->settleRemoval($command->operationId, $command->isRemoved, $command->diagnostic);
    }
}
