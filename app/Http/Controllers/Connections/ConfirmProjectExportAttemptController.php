<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use App\Projects\Commands\ConfirmProjectExportAttempt\ConfirmProjectExportAttemptCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Confirms the folder a script reported and returns to the Projects page.
 *
 * @deprecated
 */
final readonly class ConfirmProjectExportAttemptController
{
    #[DispatchesCommand(ConfirmProjectExportAttemptCommand::class)]
    public function __invoke(string $attempt, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $export = $commands->run(new ConfirmProjectExportAttemptCommand($attempt))->get();

        $confirmed = $export->toArray();

        return $responses->backWith('confirmedProjectExport', $confirmed);
    }
}
