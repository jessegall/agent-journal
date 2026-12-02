<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Actors\Contracts\CurrentActor;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Agents\StartAgentRequest;
use App\Support\ActorReference;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Starts an agent and opens a chat between the owner and it, then goes to that chat; the owner's first message there
 * is what the agent's first run answers.
 */
final readonly class StartAgentChatController
{
    #[Dispatches(StartChatCommand::class)]
    #[Dispatches(StartAgentCommand::class)]
    public function __invoke(
        StartAgentRequest $request,
        CommandBus $commands,
        CurrentActor $actors,
        Redirector $redirect,
    ): RedirectResponse {
        $agentId = $commands->run(new StartAgentCommand(
            $request->name(),
            $request->driver(),
            $request->accountId(),
            $request->model(),
            $request->effort(),
            $request->profileKey(),
        ));

        $inboxId = $commands->run(new StartChatCommand([$actors->actor(), ActorReference::forAgent($agentId)]));

        return $redirect->route('chat.conversation', ['conversation' => $inboxId], 303);
    }
}
