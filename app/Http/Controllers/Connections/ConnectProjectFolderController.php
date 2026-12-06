<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Connections\ConnectProjectFolderRequest;
use App\Http\Responses\PageActionResponses;
use App\Projects\Commands\ConnectProjectFolder\ConnectProjectFolderCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Connects an exported folder as a project, or retries its preparation, through the bus and returns to the Projects
 * page.
 */
final readonly class ConnectProjectFolderController
{
    #[DispatchesCommand(ConnectProjectFolderCommand::class)]
    public function __invoke(
        ConnectProjectFolderRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $commands->run(new ConnectProjectFolderCommand($request->exportId(), $request->label()));

        return $responses->back();
    }
}
