<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use App\Engine\Bus\Data\EventOrigin;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Events\RecordSettledEvent;
use App\Engine\Records\RecordReference;
use Domain\Questions\Models\Question;
use Override;

/**
 * A question got its answer.
 */
final readonly class QuestionAnswered implements QuestionEvent, RecordSettledEvent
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settledRecord(): Option
    {
        return new Some(RecordReference::to(Question::class, $this->questionId));
    }
}
