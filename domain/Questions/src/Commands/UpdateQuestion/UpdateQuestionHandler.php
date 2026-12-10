<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\UpdateQuestion;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Models\Question;

#[Handles(UpdateQuestionCommand::class)]
final readonly class UpdateQuestionHandler extends CommandHandler
{
    /**
     * Updates the question with the given changes.
     */
    public function handle(Question $question, UpdateQuestionData $data): Question
    {
        $question->updateWith($data);

        return $question;
    }
}
