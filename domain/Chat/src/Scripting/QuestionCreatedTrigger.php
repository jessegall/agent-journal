<?php

declare(strict_types=1);

namespace Domain\Chat\Scripting;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Scripting\Contracts\ScriptTrigger;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\Models\Question;
use Domain\Questions\QuestionsApi;
use Domain\Questions\QuestionsDomain;
use Override;
use PhpOption\Option;

/**
 * A question that was asked, with the chat it was asked in, for agents and users alike.
 */
#[RequiresOptionalDomain(QuestionsDomain::class)]
final readonly class QuestionCreatedTrigger implements ScriptTrigger
{
    public function __construct(private QuestionsApi $questions) {}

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
        $question = $this->questions->find($occurrence->questionId);

        return $question->map(
            static fn (Question $found): QuestionCreatedPayload => QuestionCreatedPayload::of($found, $occurrence),
        );
    }
}
