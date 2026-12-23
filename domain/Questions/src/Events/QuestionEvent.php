<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Agents\Contracts\AgentWaitChangeEvent;
use Domain\Questions\Models\Question;

/**
 * Something happened to a question, and so to what its agent waits for.
 */
#[PlacedIn(Question::class, 'questionId')]
interface QuestionEvent extends AgentWaitChangeEvent
{
    /**
     * The number the record goes by.
     */
    public int $number { get; }

    /**
     * The id of the question the event is about.
     */
    public string $questionId { get; }
}
