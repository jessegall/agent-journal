<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use App\Projects\Commands\CancelProjectExportAttempt\CancelProjectExportAttemptCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Gives up a request to add a folder by its script and returns to the Projects page.
 */
final readonly class CancelProjectExportAttemptController
{
    #[DispatchesCommand(CancelProjectExportAttemptCommand::class)]
    public function __invoke(string $attempt, CommandBus $commands, PageActionResponses $responses): RedirectResponse
    {
        $commands->run(new CancelProjectExportAttemptCommand($attempt));

        return $responses->back();
    }
}
