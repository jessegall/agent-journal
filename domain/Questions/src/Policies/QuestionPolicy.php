<?php

declare(strict_types=1);

namespace Domain\Questions\Policies;

use App\Access\Contracts\Policy;
use App\Actors\Contracts\Actor;
use Domain\Questions\Models\Question;

/**
 * Who may act on questions: the grant decides.
 */
final readonly class QuestionPolicy implements Policy
{
    public static function model(): string
    {
        return Question::class;
    }
}
