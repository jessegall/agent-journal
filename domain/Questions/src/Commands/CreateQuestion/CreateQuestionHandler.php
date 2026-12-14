<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\CreateQuestion;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\CurrentRun;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Dtos\QuestionOrigin;
use Domain\Questions\Models\Question;

#[Handles(CreateQuestionCommand::class)]
final readonly class CreateQuestionHandler extends CommandHandler
{
    public function __construct(private CurrentRun $run) {}

    /**
     * Creates the question with the next number.
     */
    public function handle(Actor $actor, CreateQuestionData $data): Question
    {
        $origin = QuestionOrigin::from(['runSubject' => $this->run->subject()]);

        return Question::create($actor, $origin, $data);
    }
}
