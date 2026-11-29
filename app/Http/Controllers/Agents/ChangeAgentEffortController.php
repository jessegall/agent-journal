<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Agents\Commands\ChangeAgentEffort\ChangeAgentEffortCommand;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Agents\ChangeAgentEffortRequest;
use App\Http\Responses\PageActionAnswers;
use Illuminate\Http\RedirectResponse;

/**
 * Changes the effort of the agent's session from its menu above the composer and returns to the page.
 */
final readonly class ChangeAgentEffortController
{
    #[Dispatches(ChangeAgentEffortCommand::class)]
    public function __invoke(
        ChangeAgentEffortRequest $request,
        string $agent,
        CommandBus $commands,
        PageActionAnswers $answers,
    ): RedirectResponse {
        $commands->run($request->command($agent));

        return $answers->back();
    }
}
