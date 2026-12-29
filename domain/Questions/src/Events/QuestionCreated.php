<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A question was created.
 */
final readonly class QuestionCreated implements QuestionEvent
{
    /**
     * @param  string  $questionId
     * @param  int  $number
     * @param  string  $actorId  the actor whose question it is
     * @param  Option<string>  $runSubject  the subject of the run the question was asked in, such as its chat; none outside a run
     * @param  Option<string>  $parentActorId  the agent above the one that asked
     */
    public function __construct(
        public string $questionId,
        public int $number,
        public string $actorId,
        public Option $runSubject = new None(),
        public Option $parentActorId = new None(),
    ) {}
}
