<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Agents\Commands\SwitchAgent\SwitchAgentCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Agents\SwitchAgentRequest;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class SwitchAgentController
{
    #[DispatchesCommand(SwitchAgentCommand::class)]
    public function __invoke(
        SwitchAgentRequest $request,
        string $agent,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run($request->command($agent));

        return $responses->back();
    }
}
