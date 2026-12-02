<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Projects\Commands\RemoveProjectWorktree\RemoveProjectWorktreeCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Removes an agent's clean worktree through the bus and returns to the Projects page; a kept one says why.
 */
final readonly class RemoveProjectWorktreeController
{
    #[Dispatches(RemoveProjectWorktreeCommand::class)]
    public function __invoke(string $tree, CommandBus $commands, Redirector $redirect): RedirectResponse
    {
        $commands->run(new RemoveProjectWorktreeCommand($tree));

        return $redirect->back(303);
    }
}
