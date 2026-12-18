<?php

declare(strict_types=1);

namespace Domain\Questions\Scripting;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Scripting\Contracts\ScriptTrigger;
use Domain\Questions\Dto\QuestionCreatedPayload;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\Models\Question;
use Override;

/**
 * A question that was created, with the chat it was created in, for agents and users alike.
 */
final readonly class QuestionCreatedTrigger implements ScriptTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'QuestionCreated';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function source(): string
    {
        return QuestionCreated::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recipients(): array
    {
        return [
            'Agent',
            'User',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): string
    {
        return QuestionCreatedPayload::class;
    }

    /**
     * {@inheritDoc}
     *
     * @param  QuestionCreated  $occurrence
     */
    #[Override]
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        $question = Question::findById($occurrence->questionId);

        return $question->map(
            static fn (Question $found): QuestionCreatedPayload => QuestionCreatedPayload::of($found, $occurrence),
        );
    }
}
