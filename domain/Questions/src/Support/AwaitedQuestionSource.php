<?php

declare(strict_types=1);

namespace Domain\Questions\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Contracts\AwaitedAnswerSource;
use Domain\Core\Agents\Dto\AwaitedAnswer;
use Domain\Core\Agents\Dto\AwaitedAnswers;
use Domain\Questions\Models\Question;
use Override;

/**
 * The open questions of an agent, which wait for its user.
 */
final readonly class AwaitedQuestionSource implements AwaitedAnswerSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function awaitedBy(Actor $actor, int $most): AwaitedAnswers
    {
        $open = Question::query()->forActor($actor)->open();
        $answers = $open->clone()->firstAsked($most)->get()->map(self::answerOf(...))->values()->all();
        $count = count($answers) < $most ? count($answers) : $open->count();

        return new AwaitedAnswers($answers, $count);
    }

    /**
     * The line of the question.
     */
    private static function answerOf(Question $question): AwaitedAnswer
    {
        $line = __('questions.overview.awaited', [
            'number' => $question->number,
            'id' => $question->id,
            'time' => $question->created_at->toIso8601String(),
            'title' => $question->title,
        ]);

        return new AwaitedAnswer($question->created_at, $line);
    }
}
