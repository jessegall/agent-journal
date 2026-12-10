<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use App\Projects\Commands\TakeProjectFromAgent\TakeProjectFromAgentCommand;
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
