<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Models\Agent;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Documents\Http\Requests\DocumentFeedbackRequest;
use Domain\Documents\Http\Resolvers\FeedbackAgentResolver;
use Illuminate\Http\RedirectResponse;

/**
 * Asks an agent the reader may see for feedback on a document, or on lines of it, with a message in their chat, opened
 * and sent in one start.
 *
 * @deprecated
 */
final readonly class RequestDocumentFeedbackPageController
{
    #[DispatchesCommand(StartChatCommand::class)]
    public function __invoke(
        DocumentFeedbackRequest $request,
        FeedbackAgentResolver $feedbackAgent,
        CurrentActor $actors,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $agent = $feedbackAgent->resolve();

        $members = [
            $actors->actor(),
            ActorReference::ofClass(Agent::class, $agent->id),
        ];

        $commands->run(new StartChatCommand(
            $members,
            firstMessage: "Please give me feedback on {$request->subject()}.",
        ));

        return $responses->back();
    }
}
