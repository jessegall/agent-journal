<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use App\Projects\Commands\RemoveProjectWorktree\RemoveProjectWorktreeCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Removes an agent's clean worktree through the bus and returns to the Projects page; a kept one says why.
 */
final readonly class RemoveProjectWorktreeController
{
    #[DispatchesCommand(RemoveProjectWorktreeCommand::class)]
    public function __invoke(string $tree, CommandBus $commands, PageActionResponses $responses): RedirectResponse
    {
        $commands->run(new RemoveProjectWorktreeCommand($tree));

        return $responses->back();
    }
}
