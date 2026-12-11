<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\CurrentActor;
use Domain\Chat\ChatStore;
use Domain\Chat\Http\Requests\AnswerChatQuestionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class AnswerChatQuestionController
{
    public function __construct(
        private ChatStore $chats,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Answers the agent's question from its card in the chat and goes back.
     */
    public function __invoke(AnswerChatQuestionRequest $request): RedirectResponse
    {
        $actor = $this->current->actor();
        $this->chats->answerQuestion($actor, $request->inboxId(), $request->questionId(), $request->answer());

        return $this->redirect->back();
    }
}
