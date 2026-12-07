<?php

declare(strict_types=1);

namespace App\Projects\Commands\SettleWorktreeRemoval;

use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Projects\Models\ProjectWorktree;
use App\Resolvers\Projects\ProjectWorktreeResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

#[RunContext(CommandEntry::DriverWorker, 'worktree removal')]
final readonly class SettleWorktreeRemovalHandler implements CommandHandler
{
    /**
     * @param  ProjectWorktreeResolver<ProjectWorktree>  $worktree
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('treeId'), Lock]
        private ProjectWorktreeResolver $worktree,

    ) {}

    public function handle(SettleWorktreeRemovalCommand $command): void
    {
        $tree = $this->worktree->resolve();

        $tree->settleRemoval($command->operationId, $command->isRemoved, $command->diagnostic);
    }
}
