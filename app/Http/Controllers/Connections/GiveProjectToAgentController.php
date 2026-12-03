<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Connections\GiveProjectToAgentRequest;
use App\Projects\Commands\GiveProjectToAgent\GiveProjectToAgentCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Gives an agent a project's folder to work in through the bus, and returns to the Projects page.
 */
final readonly class GiveProjectToAgentController
{
    #[Dispatches(GiveProjectToAgentCommand::class)]
    public function __invoke(
        string $project,
        string $agent,
        GiveProjectToAgentRequest $request,
        CommandBus $commands,
        Redirector $redirect,
    ): RedirectResponse {
        $commands->run(new GiveProjectToAgentCommand($project, $agent, $request->mode()));

        return $redirect->back(303);
    }
}
