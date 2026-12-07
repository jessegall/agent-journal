<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Agents\Commands\ChangeAgentRunSettings\ChangeAgentRunSettingsCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Agents\ChangeAgentModelRequest;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * Changes the model of the agent's session from its menu above the composer and returns to the page.
 */
final readonly class ChangeAgentModelController
{
    #[DispatchesCommand(ChangeAgentRunSettingsCommand::class)]
    public function __invoke(
        ChangeAgentModelRequest $request,
        string $agent,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run($request->command($agent));

        return $responses->back();
    }
}
