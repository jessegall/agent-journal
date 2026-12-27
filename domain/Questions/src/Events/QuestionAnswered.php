<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use App\Engine\Bus\Data\EventOrigin;
use App\Engine\Options\Option;

/**
 * A question got its answer.
 */
final readonly class QuestionAnswered implements QuestionEvent
{
    /**
     * @param  string  $questionId
     * @param  int  $number
     * @param  string  $actorId  the actor whose question it is
     * @param  Option<string>  $inboxId
     * @param  EventOrigin  $origin
     */
    public function __construct(
        public string $questionId,
        public int $number,
        public string $actorId,
        public Option $inboxId,
        public EventOrigin $origin,
    ) {}
}
