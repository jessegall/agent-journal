<?php

declare(strict_types=1);

namespace Domain\Questions\Policies;

use App\Access\Contracts\Policy;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use Domain\Questions\Models\Question;
use Illuminate\Auth\Access\Response;

/**
 * Who may answer a question: only the actor it was asked of.
 */
final readonly class QuestionPolicy implements Policy
{
    public static function model(): string
    {
        return Question::class;
    }

    public function answerQuestion(Actor $caller, Question $question): Response
    {
        if (! $question->target->isSameAs(ActorReference::of($caller))) {
            return Response::deny('Only the actor the question was asked of answers it.');
        }

        return Response::allow();
    }
}
