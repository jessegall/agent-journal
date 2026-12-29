<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\DeleteQuestion;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Questions\Jobs\ShowQuestionCard;
use Domain\Questions\Models\Question;
use Generator;

#[Handles(DeleteQuestionCommand::class)]
final readonly class DeleteQuestionHandler extends CommandHandler
{
    /**
     * Deletes the question.
     */
    public function handle(DeleteQuestionCommand $command, Question $question): Generator
    {
        $question->delete();

        yield new ShowQuestionCard($command->questionId);
    }
}
