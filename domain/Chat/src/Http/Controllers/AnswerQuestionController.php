<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use Domain\Chat\Dtos\QuestionAnswerInput;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Answers the question card the viewer was asked; the command checks the viewer is its target.
 */
final readonly class AnswerQuestionController
{
    #[DispatchesCommand(AnswerQuestionCommand::class)]
    public function __invoke(QuestionAnswerInput $input, CommandBus $commands, PageActionResponses $responses): RedirectResponse
    {
        $commands->run(new AnswerQuestionCommand($input->questionId, $input->answer));

        return $responses->back();
    }
}
