<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Connections;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Projects\Commands\CancelProjectExportAttempt\CancelProjectExportAttemptCommand;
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
