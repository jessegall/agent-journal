<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use Domain\Chat\Dtos\QuestionAnswerInput;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Answers the question card the viewer was asked; the command checks the viewer is its target.
 *
 * @deprecated
 */
final readonly class AnswerQuestionController
{
    #[DispatchesCommand(AnswerQuestionCommand::class)]
    public function __invoke(QuestionAnswerInput $input, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new AnswerQuestionCommand($input->questionId, $input->answer));

        return $responses->back();
    }
}
