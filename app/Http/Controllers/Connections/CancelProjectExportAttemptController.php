<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Projects\Commands\CancelProjectExportAttempt\CancelProjectExportAttemptCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Gives up a request to add a folder by its script and returns to the Projects page.
 */
final readonly class CancelProjectExportAttemptController
{
    #[Dispatches(CancelProjectExportAttemptCommand::class)]
    public function __invoke(string $attempt, CommandBus $commands, Redirector $redirect): RedirectResponse
    {
        $commands->run(new CancelProjectExportAttemptCommand($attempt));

        return $redirect->back(303);
    }
}
