<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Connections;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Projects\Commands\ReattachProjectFolder\ReattachProjectFolderCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Brings a removed project's folder back to be prepared again through the bus and returns to the Projects page.
 *
 * @deprecated
 */
final readonly class ReattachProjectFolderController
{
    #[DispatchesCommand(ReattachProjectFolderCommand::class)]
    public function __invoke(
        string $project,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new ReattachProjectFolderCommand($project));

        return $responses->back();
    }
}
