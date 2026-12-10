<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Connections;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Projects\Commands\TakeProjectFromAgent\TakeProjectFromAgentCommand;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class TakeProjectFromAgentController
{
    #[DispatchesCommand(TakeProjectFromAgentCommand::class)]
    public function __invoke(
        string $project,
        string $agent,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new TakeProjectFromAgentCommand($project, $agent));

        return $responses->back();
    }
}
