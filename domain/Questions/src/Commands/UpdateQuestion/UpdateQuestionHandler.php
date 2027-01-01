<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\UpdateQuestion;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CauseReader;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Data\EventOrigin;
use App\Engine\Sessions\Contracts\CurrentRun;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Jobs\DockCreatedQuestion;
use Domain\Questions\Jobs\ShowQuestionCard;
use Domain\Questions\Jobs\UndockQuestion;
use Domain\Questions\Models\Question;
use Domain\Questions\Support\ChildQuestionAccess;
use Domain\Questions\Support\ShowableThings;
use Generator;

#[Handles(UpdateQuestionCommand::class)]
final readonly class UpdateQuestionHandler extends CommandHandler
{
    public function __construct(
        private CauseReader $causes,
        private ChildQuestionAccess $access,
        private ShowableThings $things,
        private CurrentRun $run,
    ) {}

    /**
     * Updates the question with the given changes, and takes it out of the docks when it ended.
     */
    public function handle(
        UpdateQuestionCommand $command,
        Question $question,
        UpdateQuestionData $data,
        Actor $actor,
    ): Generator {
        $this->access->assertMayChange($question, $actor, $data);

        $shows = $this->things->of($data->shows, $actor);

        if ($question->updateWith($actor, $data, $shows)) {
            $chain = $this->causes->causeOf($actor);
            $origin = EventOrigin::capture($actor, $chain);

            $question->recordAnswer($origin);
        }

        if ($question->status->isEnded()) {
            yield new UndockQuestion($command->questionId);
        }

        if ($shows !== []) {
            foreach ($this->run->origin() as $source) {
                yield new DockCreatedQuestion($command->questionId, $source);
            }
        }

        yield new ShowQuestionCard($command->questionId);

        return $question;
    }
}
