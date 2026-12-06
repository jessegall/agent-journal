<?php

declare(strict_types=1);

namespace App\Projects\Commands\SettleWorktreeRemoval;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Projects\ProjectWorktreeResolver;

final readonly class SettleWorktreeRemovalHandler implements CommandHandler
{
    public function handle(SettleWorktreeRemovalCommand $command): void
    {
        $tree = ProjectWorktreeResolver::all($command->treeId)->locked()->one()->resolve();
        $tree->settleRemoval($command->operationId, $command->isRemoved, $command->diagnostic);
    }
}
