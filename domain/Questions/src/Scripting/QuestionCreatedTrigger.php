<?php

declare(strict_types=1);

namespace Domain\Questions\Scripting;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\SourceOf;
use App\Engine\Bus\Contracts\EventValues;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Questions\Dto\QuestionCreatedPayload;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\Models\Question;
use Domain\Questions\QuestionsDomain;
use Domain\Scripts\Attributes\ScriptBinding;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\ScriptTrigger;
use Domain\Scripts\ScriptsDomain;
use Override;

/**
 * A question that was created, with the chat it was created in, for agents and users alike.
 */
#[RequiresOptionalDomain(ScriptsDomain::class)]
#[SourceOf(QuestionCreated::class, hasWords: false)]
#[ScriptBinding('questions.created', 'Agent', 'User')]
#[WordOf(QuestionsDomain::class, 'QuestionCreated', QuestionCreatedPayload::class)]
final readonly class QuestionCreatedTrigger implements EventValues, ScriptTrigger
{
    /**
     * {@inheritDoc}
     *
     * @param  QuestionCreated  $occurrence
     */
    #[Override]
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        $question = Question::findById($occurrence->questionId);

        return $question->map(QuestionCreatedPayload::of(?, $occurrence));
    }
}
