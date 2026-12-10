<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Agents\Commands\RenameAgent\RenameAgentCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Agents\RenameAgentRequest;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class RenameAgentController
{
    #[DispatchesCommand(RenameAgentCommand::class)]
    public function __invoke(
        string $agent,
        RenameAgentRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new RenameAgentCommand($agent, $request->name()));

        return $responses->back();
    }
}
