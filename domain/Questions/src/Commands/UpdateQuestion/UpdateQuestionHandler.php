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
    public function handle(Question $question, UpdateQuestionData $data): Question
    {
        $question->updateWith($data);

        return $question;
    }
}
