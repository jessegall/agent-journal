<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Agents\Commands\CreateMainAgent\CreateMainAgentCommand;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Agents\CreateMainAgentRequest;
use App\Http\Responses\PageActionAnswers;
use App\Projects\Contracts\ProjectDirectory;
use App\Web\Contracts\AgentConversationAddress;
use Illuminate\Http\RedirectResponse;

/**
 * Starts a new agent: it and its session are made, and the page moves on to its conversation with the agent's id
 * flashed; while no domain offers conversations it returns to the page it came from.
 */
final readonly class CreateMainAgentController
{
    /**
     * The flash key a form reads the new agent's id from.
     */
    public const string CREATED_AGENT = 'createdAgentId';

    #[Dispatches(CreateMainAgentCommand::class)]
    public function __invoke(
        CreateMainAgentRequest $request,
        CommandBus $commands,
        PageActionAnswers $answers,
        ProjectDirectory $projects,
        AgentConversationAddress $conversations,
    ): RedirectResponse {
        $actor = $commands->run($request->command($projects));
        $conversation = $conversations->address($actor->id);

        if ($conversation === null) {
            return $answers->backWith(self::CREATED_AGENT, $actor->id);
        }

        return $answers->onToWith($conversation, self::CREATED_AGENT, $actor->id);
    }
}
