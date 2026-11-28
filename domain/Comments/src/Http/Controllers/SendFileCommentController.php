<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Controllers;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Models\Agents\Agent;
use App\Support\ActorReference;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Comments\Http\Requests\SendFileCommentRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Notifies the agent a comment on a project file is for, in a message in the chat of the user and that agent, opened
 * and sent in one start.
 */
final readonly class SendFileCommentController
{
    #[Dispatches(StartChatCommand::class)]
    public function __invoke(
        SendFileCommentRequest $request,
        CurrentActor $actors,
        CommandBus $commands,
    ): RedirectResponse {
        $members = [
            $actors->actor(),
            ActorReference::ofClass(Agent::class, $request->agentId()),
        ];

        $commands->run(new StartChatCommand($members, firstMessage: $request->firstMessage()));

        return back();
    }
}
