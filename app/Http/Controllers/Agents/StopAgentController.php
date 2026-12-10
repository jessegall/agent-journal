<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * Stops a running agent through the bus and returns to the page.
 *
 * @deprecated
 */
final readonly class StopAgentController
{
    #[DispatchesCommand(StopAgentCommand::class)]
    public function __invoke(string $agent, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new StopAgentCommand($agent));

        return $responses->back();
    }
}
