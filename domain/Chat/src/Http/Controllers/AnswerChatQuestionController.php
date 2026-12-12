<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\CreateChatQuestionAnswer\CreateChatQuestionAnswerCommand;
use Domain\Chat\Data\CreateChatQuestionAnswerData;
use Domain\Chat\Http\Requests\AnswerChatQuestionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class AnswerChatQuestionController
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Answers the agent's question from its card in the chat and goes back.
     */
    public function __invoke(AnswerChatQuestionRequest $request): RedirectResponse
    {
        $authenticatedActorId = $this->current->actor()->getKey();
        $data = CreateChatQuestionAnswerData::from(['answer' => $request->answer()]);

        $this->commands->dispatch(
            new CreateChatQuestionAnswerCommand(
                $authenticatedActorId,
                $request->inboxId(),
                $request->questionId(),
                $data,
            ),
        );

        return $this->redirect->back();
    }
}
