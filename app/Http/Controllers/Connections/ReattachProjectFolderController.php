<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Projects\Commands\ReattachProjectFolder\ReattachProjectFolderCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Brings a removed project's folder back to be prepared again through the bus and returns to the Projects page.
 */
final readonly class ReattachProjectFolderController
{
    #[Dispatches(ReattachProjectFolderCommand::class)]
    public function __invoke(
        string $project,
        CommandBus $commands,
        Redirector $redirect,
    ): RedirectResponse {
        $commands->run(new ReattachProjectFolderCommand($project));

        return $redirect->back(303);
    }
}
