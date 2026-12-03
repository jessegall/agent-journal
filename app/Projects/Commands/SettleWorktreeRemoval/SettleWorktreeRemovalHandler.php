<?php

declare(strict_types=1);

namespace App\Projects\Commands\SettleWorktreeRemoval;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\ProjectWorktree;

final readonly class SettleWorktreeRemovalHandler implements CommandHandler
{
    public function handle(SettleWorktreeRemovalCommand $command): void
    {
        $tree = ProjectWorktree::findLocked($command->receipt->treeId);
        $tree->settleRemoval($command->receipt);
    }
}
