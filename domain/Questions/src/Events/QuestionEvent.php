<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use App\States\Contracts\Events\Event;
use Domain\Questions\QuestionEntity;

/**
 * A fact about a question: every event of that subject implements it, so a listener typed on it receives them all.
 */
interface QuestionEvent extends Event, QuestionEntity
{
    public string $questionId { get; }
}
