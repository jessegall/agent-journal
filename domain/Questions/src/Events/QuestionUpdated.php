<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use Domain\Questions\Enums\QuestionStatus;

/**
 * A question changed.
 */
final readonly class QuestionUpdated implements QuestionEvent
{
    /**
     * @param  string  $questionId
     * @param  int  $number
     * @param  string  $actorId  the actor whose question it is
     * @param  QuestionStatus  $status
     */
    public function __construct(
        public string $questionId,
        public int $number,
        public string $actorId,
        public QuestionStatus $status,
    ) {}
}
