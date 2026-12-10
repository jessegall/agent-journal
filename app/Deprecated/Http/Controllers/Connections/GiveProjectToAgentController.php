<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Connections;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Connections\GiveProjectToAgentRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Projects\Commands\GiveProjectToAgent\GiveProjectToAgentCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Gives an agent a project's folder to work in through the bus, and returns to the Projects page.
 *
 * @deprecated
 */
final readonly class GiveProjectToAgentController
{
    #[DispatchesCommand(GiveProjectToAgentCommand::class)]
    public function __invoke(
        string $project,
        string $agent,
        GiveProjectToAgentRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new GiveProjectToAgentCommand($project, $agent, $request->mode()));

        return $responses->back();
    }
}
