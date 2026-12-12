<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\CreateQuestionReply\CreateQuestionReplyCommand;
use Domain\Chat\Data\CreateQuestionReplyData;
use Domain\Chat\Http\Requests\ReplyChatQuestionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class ReplyChatQuestionController
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Answers the agent's question from its card in the chat and goes back.
     */
    public function __invoke(ReplyChatQuestionRequest $request): RedirectResponse
    {
        $authenticatedActorId = $this->current->actor()->getKey();
        $data = new CreateQuestionReplyData($request->reply());
        $this->commands->dispatch(
            new CreateQuestionReplyCommand($authenticatedActorId, $request->inboxId(), $request->questionId(), $data),
        );

        return $this->redirect->back();
    }
}
