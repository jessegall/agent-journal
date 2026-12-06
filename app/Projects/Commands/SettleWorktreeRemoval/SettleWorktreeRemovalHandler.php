<?php

declare(strict_types=1);

namespace App\Projects\Commands\SettleWorktreeRemoval;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Projects\ProjectWorktreeResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class SettleWorktreeRemovalHandler implements CommandHandler
{
    public function __construct(#[Resolver(lock: true)]
        private ProjectWorktreeResolver $projectWorktreeResolver) {}

    public function handle(SettleWorktreeRemovalCommand $command): void
    {
        $tree = $this->projectWorktreeResolver->all($command->treeId)->one()->resolve();
        $tree->settleRemoval($command->operationId, $command->isRemoved, $command->diagnostic);
    }
}
