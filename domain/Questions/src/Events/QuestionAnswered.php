<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use App\Engine\Bus\Data\EventOrigin;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Arr;

/**
 * A question got its answer.
 */
final readonly class QuestionAnswered implements QuestionEvent
{
    /**
     * @param  string  $questionId
     * @param  int  $number
     * @param  string  $actorId  the actor whose question it is; empty for an event queued before events held it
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

    /**
     * Restores queued answers, including earlier events that had answer text and no routing information.
     *
     * @param  array{questionId: string, number: int, actorId?: string, inboxId?: Option<string>, origin?: EventOrigin}  $values
     * @return void
     */
    public function __unserialize(array $values): void
    {
        $this->questionId = $values['questionId'];
        $this->number = $values['number'];
        $this->actorId = (string) Arr::get($values, 'actorId');
        $this->inboxId = $values['inboxId'] ?? new None();

        if (array_key_exists('origin', $values)) {
            $this->origin = $values['origin'];
        }
    }
}
