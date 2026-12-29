<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\UpdateQuestion;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CauseReader;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Data\EventOrigin;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Jobs\ShowQuestionCard;
use Domain\Questions\Jobs\UndockQuestion;
use Domain\Questions\Models\Question;
use Generator;

#[Handles(UpdateQuestionCommand::class)]
final readonly class UpdateQuestionHandler extends CommandHandler
{
    public function __construct(private CauseReader $causes) {}

    /**
     * Updates the question with the given changes, and takes it out of the docks when it ended.
     */
    public function handle(
        UpdateQuestionCommand $command,
        Question $question,
        UpdateQuestionData $data,
        Actor $actor,
    ): Generator {
        if ($question->updateWith($actor, $data)) {
            $chain = $this->causes->causeOf($actor);
            $origin = EventOrigin::capture($actor, $chain);

            $question->recordAnswer($origin);
        }

        if ($question->status->isEnded()) {
            yield new UndockQuestion($command->questionId);
        }

        yield new ShowQuestionCard($command->questionId);

        return $question;
    }
}
