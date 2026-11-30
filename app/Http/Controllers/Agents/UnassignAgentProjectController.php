<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Agents\AgentProjectNotice;
use App\Agents\Commands\UnassignAgentProject\UnassignAgentProjectCommand;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Agents\UnassignAgentProjectRequest;
use App\Http\Responses\PageActionAnswers;
use App\Models\Agents\Agent;
use Illuminate\Http\RedirectResponse;

final readonly class UnassignAgentProjectController
{
    #[Dispatches(UnassignAgentProjectCommand::class)]
    public function __invoke(
        UnassignAgentProjectRequest $request,
        Agent $agent,
        CommandBus $commands,
        PageActionAnswers $answers,
    ): RedirectResponse {
        $receipt = $commands->run($request->command($agent));

        return $answers->backWithNotice(AgentProjectNotice::of($agent, $receipt));
    }
}
