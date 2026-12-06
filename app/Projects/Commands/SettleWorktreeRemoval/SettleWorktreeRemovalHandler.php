<?php

declare(strict_types=1);

namespace App\Projects\Commands\SettleWorktreeRemoval;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\ProjectWorktree;
use App\Resolvers\Projects\ProjectWorktreeResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

final readonly class SettleWorktreeRemovalHandler implements CommandHandler
{
    /**
     * @param  ProjectWorktreeResolver<mixed> & RecordResolver<ProjectWorktree>  $projectWorktree
     */
    public function __construct(
        #[Locked]
        #[Scoped([new IdScope(new EntryValue('command.treeId'))])]
        private ProjectWorktreeResolver&RecordResolver $projectWorktree
    ) {}

    public function handle(SettleWorktreeRemovalCommand $command): void
    {
        $tree = $this->projectWorktree->resolve();
        $tree->settleRemoval($command->operationId, $command->isRemoved, $command->diagnostic);
    }
}
