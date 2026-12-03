<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Projects\Commands\ConfirmProjectExportAttempt\ConfirmProjectExportAttemptCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Confirms the folder a script reported and returns to the Projects page.
 */
final readonly class ConfirmProjectExportAttemptController
{
    #[Dispatches(ConfirmProjectExportAttemptCommand::class)]
    public function __invoke(string $attempt, CommandBus $commands, Redirector $redirect): RedirectResponse
    {
        $commands->run(new ConfirmProjectExportAttemptCommand($attempt));

        return $redirect->back(303);
    }
}
