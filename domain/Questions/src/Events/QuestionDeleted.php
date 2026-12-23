<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

/**
 * A question was deleted.
 */
final readonly class QuestionDeleted implements QuestionEvent
{
    /**
     * @param  string  $questionId
     * @param  int  $number
     * @param  string  $actorId  the actor whose question it is
     */
    public function __construct(public string $questionId, public int $number, public string $actorId) {}
}
