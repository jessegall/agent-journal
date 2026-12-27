<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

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
     */
    public function __construct(public string $questionId, public int $number, public string $actorId) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletedRecord(): RecordReference
    {
        return RecordReference::to(Question::class, $this->questionId);
    }
}
