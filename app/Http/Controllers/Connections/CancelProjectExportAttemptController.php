<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use App\Projects\Commands\CancelProjectExportAttempt\CancelProjectExportAttemptCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Gives up a request to add a folder by its script and returns to the Projects page.
 *
 * @deprecated
 */
final readonly class CancelProjectExportAttemptController
{
    #[DispatchesCommand(CancelProjectExportAttemptCommand::class)]
    public function __invoke(string $attempt, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new CancelProjectExportAttemptCommand($attempt));

        return $responses->back();
    }
}
