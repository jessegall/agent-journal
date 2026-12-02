<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Connections\ChooseProjectWorkspaceRequest;
use App\Projects\Commands\ChooseProjectWorkspace\ChooseProjectWorkspaceCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Moves an agent to work in one of its granted projects through the bus, now or once its session left, and returns to
 * the Projects page.
 */
final readonly class ChooseProjectWorkspaceController
{
    #[Dispatches(ChooseProjectWorkspaceCommand::class)]
    public function __invoke(
        string $project,
        string $agent,
        ChooseProjectWorkspaceRequest $request,
        CommandBus $commands,
        Redirector $redirect,
    ): RedirectResponse {
        $commands->run(new ChooseProjectWorkspaceCommand($agent, $project, $request->requestId()));

        return $redirect->back(303);
    }
}
