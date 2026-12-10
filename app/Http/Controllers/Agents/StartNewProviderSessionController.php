<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Agents\Commands\StartNewProviderSession\StartNewProviderSessionCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * Starts a new provider session for the agent through the bus and returns to the page.
 *
 * @deprecated
 */
final readonly class StartNewProviderSessionController
{
    #[DispatchesCommand(StartNewProviderSessionCommand::class)]
    public function __invoke(string $agent, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new StartNewProviderSessionCommand($agent));

        return $responses->back();
    }
}
