<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\UpdateQuestion;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Jobs\UndockQuestion;
use Domain\Questions\Models\Question;
use Generator;

#[Handles(UpdateQuestionCommand::class)]
final readonly class UpdateQuestionHandler extends CommandHandler
{
    /**
     * Updates the question with the given changes, and takes it out of the docks when it ended.
     */
    public function handle(UpdateQuestionCommand $command, Question $question, UpdateQuestionData $data): Generator
    {
        $question->updateWith($data);

        if ($question->status->isEnded()) {
            yield new UndockQuestion($command->questionId);
        }

        return $question;
    }
}
