<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Models\Agent;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use App\Sessions\Contracts\AgentDirectory;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Documents\Http\Requests\DocumentFeedbackRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Asks an agent the reader may see for feedback on a document, or on lines of it, with a message in their chat, opened
 * and sent in one start.
 */
final readonly class AskDocumentFeedbackPageController
{
    #[Dispatches(StartChatCommand::class)]
    public function __invoke(
        DocumentFeedbackRequest $request,
        AgentDirectory $agents,
        CurrentActor $actors,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $agent = $agents->visibleAgent($request->agentId());

        $members = [
            $actors->actor(),
            ActorReference::ofClass(Agent::class, $agent->agentId),
        ];

        $commands->run(new StartChatCommand(
            $members,
            firstMessage: "Please give me feedback on {$request->subject()}.",
        ));

        return $responses->back();
    }
}
