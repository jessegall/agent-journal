<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\AnswerQuestion;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Models\Question;

#[Handles(AnswerQuestionCommand::class)]
final readonly class AnswerQuestionHandler extends CommandHandler
{
    /**
     * Gives the question its answer.
     */
    public function handle(Question $question, AnswerQuestionData $data): Question
    {
        $question->answer($data);

        return $question;
    }
}
