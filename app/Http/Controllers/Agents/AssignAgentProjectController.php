<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Agents\AgentProjectNotice;
use App\Agents\Commands\AssignAgentProject\AssignAgentProjectCommand;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Agents\AssignAgentProjectRequest;
use App\Http\Responses\PageActionAnswers;
use App\Models\Agents\Agent;
use App\Projects\Contracts\ProjectDirectory;
use Illuminate\Http\RedirectResponse;

final readonly class AssignAgentProjectController
{
    #[Dispatches(AssignAgentProjectCommand::class)]
    public function __invoke(
        AssignAgentProjectRequest $request,
        Agent $agent,
        CommandBus $commands,
        PageActionAnswers $answers,
        ProjectDirectory $projects,
    ): RedirectResponse {
        $receipt = $commands->run($request->command($agent, $projects));

        return $answers->backWithNotice(AgentProjectNotice::of($agent, $receipt));
    }
}
