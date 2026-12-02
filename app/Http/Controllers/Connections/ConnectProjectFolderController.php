<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Connections\ConnectProjectFolderRequest;
use App\Projects\Commands\ConnectProjectFolder\ConnectProjectFolderCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Connects an exported folder as a project, or retries its preparation, through the bus and returns to the Projects
 * page.
 */
final readonly class ConnectProjectFolderController
{
    #[Dispatches(ConnectProjectFolderCommand::class)]
    public function __invoke(
        ConnectProjectFolderRequest $request,
        CommandBus $commands,
        Redirector $redirect,
    ): RedirectResponse {
        $commands->run(new ConnectProjectFolderCommand($request->exportId(), $request->label()));

        return $redirect->back(303);
    }
}
