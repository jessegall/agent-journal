<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\CreateQuestion;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Models\Question;

#[Handles(CreateQuestionCommand::class)]
final readonly class CreateQuestionHandler extends CommandHandler
{
    /**
     * Creates the question with the next number.
     */
    public function handle(Actor $actor, CreateQuestionData $data): Question
    {
        return Question::create($actor, $data);
    }
}
