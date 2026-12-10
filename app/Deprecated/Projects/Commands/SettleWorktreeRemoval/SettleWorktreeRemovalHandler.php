<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\SettleWorktreeRemoval;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Projects\Commands\SettleWorktreeRemoval\SettleWorktreeRemovalCommand;

/**
 * @deprecated
 */
final readonly class SettleWorktreeRemovalHandler implements CommandHandler
{
    /**
     * @param  ProjectResolver<Project>  $project
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProjectResolver $project,

    ) {}

    public function handle(SettleWorktreeRemovalCommand $command): void
    {
        $tree = $this->project->byId($command->projectId)->resolve()->getProjectWorktree($command->treeId);

        $tree->settleRemoval($command->operationId, $command->isRemoved, $command->diagnostic);
    }
}
