<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\AnswerChatQuestion\AnswerChatQuestionCommand;
use Domain\Chat\Http\Requests\AnswerChatQuestionRequest;
use Domain\Questions\Data\AnswerQuestionData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class AnswerChatQuestionController
{
    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
    ) {}

    /**
     * Answers the agent's question from its card in the chat and goes back.
     */
    public function __invoke(AnswerChatQuestionRequest $request): RedirectResponse
    {
        $data = AnswerQuestionData::from(['answer' => $request->answer()]);

        $this->commands->dispatch(
            new AnswerChatQuestionCommand(
                $request->inboxId(),
                $request->questionId(),
                $data,
            ),
        );

        return $this->redirect->back();
    }
}
