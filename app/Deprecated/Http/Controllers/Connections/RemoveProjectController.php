<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Connections;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Projects\Commands\RemoveProject\RemoveProjectCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Removes an exported project through the bus and returns to the Projects page; agents still working in it refuse.
 *
 * @deprecated
 */
final readonly class RemoveProjectController
{
    #[DispatchesCommand(RemoveProjectCommand::class)]
    public function __invoke(
        string $project,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new RemoveProjectCommand($project));
        $list = route('connections.projects', absolute: false);

        return $responses->toWithNotice($list, 'Project disconnected');
    }
}
