<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Agents\Commands\DecideAgentDispatch\DecideAgentDispatchCommand;
use App\Agents\Enums\DispatchDecision;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Agents\DecideAgentDispatchRequest;
use App\Http\Responses\PageActionAnswers;
use Illuminate\Http\RedirectResponse;

/**
 * The owner declines a subagent a parent asked for on another project, exactly as shown, and returns to the page.
 */
final readonly class DeclineAgentDispatchController
{
    #[Dispatches(DecideAgentDispatchCommand::class)]
    public function __invoke(
        DecideAgentDispatchRequest $request,
        string $dispatch,
        CommandBus $commands,
        PageActionAnswers $answers,
    ): RedirectResponse {
        $commands->run(new DecideAgentDispatchCommand($dispatch, $request->digest(), DispatchDecision::Declined));

        return $answers->back();
    }
}
