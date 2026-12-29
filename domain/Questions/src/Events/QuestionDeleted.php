<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Questions\Models\Question;
use Override;

/**
 * A question was deleted.
 */
final readonly class QuestionDeleted implements QuestionEvent, RecordDeletedEvent
{
    /**
     * @param  string  $questionId
     * @param  int  $number
     * @param  string  $actorId  the actor whose question it is
     * @param  string  $title
     * @param  bool  $wasOpen  whether it still waited for an answer
     * @param  Option<string>  $parentActorId  the agent above the one that asked
     */
    public function __construct(
        public string $questionId,
        public int $number,
        public string $actorId,
        public string $title,
        public bool $wasOpen,
        public Option $parentActorId = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletedRecord(): RecordReference
    {
        return RecordReference::to(Question::class, $this->questionId);
    }
}
