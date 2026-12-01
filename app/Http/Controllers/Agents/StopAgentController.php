<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Stops a running agent through the bus and returns to the page.
 */
final readonly class StopAgentController
{
    #[Dispatches(StopAgentCommand::class)]
    public function __invoke(string $agent, CommandBus $commands, Redirector $redirect): RedirectResponse
    {
        $commands->run(new StopAgentCommand($agent));

        return $redirect->back(303);
    }
}
