<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\DeleteQuestion;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Questions\Jobs\UndockQuestion;
use Domain\Questions\Models\Question;
use Generator;

#[Handles(DeleteQuestionCommand::class)]
final readonly class DeleteQuestionHandler extends CommandHandler
{
    /**
     * Deletes the question and takes it out of the docks.
     */
    public function handle(DeleteQuestionCommand $command, Question $question): Generator
    {
        $question->delete();

        yield new UndockQuestion($command->questionId);
    }
}
