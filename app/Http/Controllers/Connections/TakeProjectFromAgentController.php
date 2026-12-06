<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use App\Projects\Commands\TakeProjectFromAgent\TakeProjectFromAgentCommand;
use Illuminate\Http\RedirectResponse;

final readonly class TakeProjectFromAgentController
{
    #[DispatchesCommand(TakeProjectFromAgentCommand::class)]
    public function __invoke(
        string $project,
        string $agent,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $commands->run(new TakeProjectFromAgentCommand($project, $agent));

        return $responses->back();
    }
}
