<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Connections\AskProjectExportRequest;
use App\Projects\Commands\AskProjectExport\AskProjectExportCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Asks for a folder of the machine through the bus and returns to the Projects page, where it waits for the updater.
 */
final readonly class AskProjectExportController
{
    #[Dispatches(AskProjectExportCommand::class)]
    public function __invoke(
        AskProjectExportRequest $request,
        CommandBus $commands,
        Redirector $redirect,
    ): RedirectResponse {
        $commands->run(new AskProjectExportCommand($request->exportId(), $request->hostPath()));

        return $redirect->back(303);
    }
}
