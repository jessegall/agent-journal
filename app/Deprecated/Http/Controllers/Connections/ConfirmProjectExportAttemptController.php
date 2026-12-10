<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Connections;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Projects\Commands\ConfirmProjectExportAttempt\ConfirmProjectExportAttemptCommand;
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
