<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\CreateQuestion;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\CurrentRun;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Dto\QuestionOrigin;
use Domain\Questions\Jobs\DockCreatedQuestion;
use Domain\Questions\Models\Question;
use Generator;

#[Handles(CreateQuestionCommand::class)]
final readonly class CreateQuestionHandler extends CommandHandler
{
    public function __construct(private CurrentRun $run) {}

    /**
     * Creates the question with the next number and shows it in the chat it was asked in.
     */
    public function handle(Actor $actor, CreateQuestionData $data): Generator
    {
        $origin = QuestionOrigin::from(['runSubject' => $this->run->subject()]);
        $question = Question::create($actor, $origin, $data);

        foreach ($this->run->origin() as $source) {
            yield new DockCreatedQuestion($question->id, $source);
        }

        return $question;
    }
}
