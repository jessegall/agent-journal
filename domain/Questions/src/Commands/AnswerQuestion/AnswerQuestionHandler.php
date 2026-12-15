<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\AnswerQuestion;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Jobs\CloseQuestionDock;
use Domain\Questions\Jobs\WriteQuestionAnswer;
use Domain\Questions\Models\Question;
use Generator;

#[Handles(AnswerQuestionCommand::class)]
final readonly class AnswerQuestionHandler extends CommandHandler
{
    /**
     * Gives the question its answer, writes it in the chat it was asked in and takes the question out of the docks.
     */
    public function handle(Question $question, AnswerQuestionData $data): Generator
    {
        $question->answer($data);

        yield new WriteQuestionAnswer($question->id, $question->number, $data->answer);
        yield new CloseQuestionDock($question->id);

        return $question;
    }
}
