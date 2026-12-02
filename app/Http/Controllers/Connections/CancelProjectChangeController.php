<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Projects\Commands\CancelProjectChange\CancelProjectChangeCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Cancels an agent's change that still waits for its session through the bus and returns to the Projects page.
 */
final readonly class CancelProjectChangeController
{
    #[Dispatches(CancelProjectChangeCommand::class)]
    public function __invoke(
        string $agent,
        string $change,
        CommandBus $commands,
        Redirector $redirect,
    ): RedirectResponse {
        $commands->run(new CancelProjectChangeCommand($agent, $change));

        return $redirect->back(303);
    }
}
