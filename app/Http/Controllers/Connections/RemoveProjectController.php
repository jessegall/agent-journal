<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Projects\Commands\RemoveProject\RemoveProjectCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Removes an exported project through the bus and returns to the Projects page; agents still working in it refuse.
 */
final readonly class RemoveProjectController
{
    #[Dispatches(RemoveProjectCommand::class)]
    public function __invoke(
        string $project,
        CommandBus $commands,
        Redirector $redirect,
    ): RedirectResponse {
        $commands->run(new RemoveProjectCommand($project));

        return $redirect->back(303);
    }
}
