<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use App\Projects\Commands\ConfirmProjectExportAttempt\ConfirmProjectExportAttemptCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Confirms the folder a script reported and returns to the Projects page.
 */
final readonly class ConfirmProjectExportAttemptController
{
    #[DispatchesCommand(ConfirmProjectExportAttemptCommand::class)]
    public function __invoke(string $attempt, CommandBus $commands, PageActionResponses $responses): RedirectResponse
    {
        $id = $commands->run(new ConfirmProjectExportAttemptCommand($attempt))->get();

        return $responses->backWith('linkedFolderId', $id);
    }
}
