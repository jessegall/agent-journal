<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\AnswerQuestion;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CauseReader;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Data\EventOrigin;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Jobs\ShowQuestionCard;
use Domain\Questions\Jobs\UndockQuestion;
use Domain\Questions\Jobs\WriteQuestionAnswer;
use Domain\Questions\Models\Question;
use Domain\Questions\Support\ChildQuestionAccess;
use Generator;

#[Handles(AnswerQuestionCommand::class)]
final readonly class AnswerQuestionHandler extends CommandHandler
{
    public function __construct(private CauseReader $causes, private ChildQuestionAccess $access) {}

    /**
     * Gives the question its answer, writes it in the chat of the question and takes the question out of the docks.
     */
    public function handle(
        AnswerQuestionCommand $command,
        Question $question,
        AnswerQuestionData $data,
        Actor $actor,
    ): Generator {
        $this->access->assertMayAnswer($question, $actor);

        $chain = $this->causes->causeOf($actor);
        $origin = EventOrigin::capture($actor, $chain);

        $question->answer($data, $origin);

        foreach ($question->answer as $answer) {
            yield new WriteQuestionAnswer($command->questionId, $question->number, $answer, $question->inbox_id);
        }

        yield new UndockQuestion($command->questionId);
        yield new ShowQuestionCard($command->questionId);

        return $question;
    }
}
