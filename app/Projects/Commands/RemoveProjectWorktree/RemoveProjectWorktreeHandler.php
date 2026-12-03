<?php

declare(strict_types=1);

namespace App\Projects\Commands\RemoveProjectWorktree;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Project\ProjectWorktreeService;

final readonly class RemoveProjectWorktreeHandler implements CommandHandler
{
    public function __construct(private ProjectWorktreeService $worktrees) {}

    public function handle(RemoveProjectWorktreeCommand $command): void
    {
        $this->worktrees->remove($command->worktreeId);
    }
}
