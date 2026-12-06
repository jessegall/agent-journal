<?php

declare(strict_types=1);

namespace App\Projects\Commands\SettleWorktreeRemoval;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\ProjectWorktree;
use App\Resolvers\Projects\ProjectWorktreeResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

// ----------[ Resolver Scopes ]----------

#[Scoped(ProjectWorktree::class, [
    new IdScope(new EntryValue('command.treeId')),
])]

// ----------[ Class ]----------

final readonly class SettleWorktreeRemovalHandler implements CommandHandler
{
    /**
     * @param  ProjectWorktreeResolver<ProjectWorktree>  $worktree
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private ProjectWorktreeResolver $worktree,

    ) {}

    public function handle(SettleWorktreeRemovalCommand $command): void
    {
        $tree = $this->worktree->resolve();
        $tree->settleRemoval($command->operationId, $command->isRemoved, $command->diagnostic);
    }
}
