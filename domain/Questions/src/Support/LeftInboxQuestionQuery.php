<?php

declare(strict_types=1);

namespace Domain\Questions\Support;

use App\Actors\ActorReference;
use App\Support\Eloquent\JournalBuilder;
use Domain\Questions\Models\Question;

/**
 * The questions of an inbox that were put to one recipient, as the keys a notification clean-up names.
 */
final readonly class LeftInboxQuestionQuery
{
    /**
     * @return JournalBuilder<Question>
     */
    public function keysFor(string $inboxId, ActorReference $recipient): JournalBuilder
    {
        return Question::query()->forInbox($inboxId)->withTargetType($recipient->type)->ofTarget($recipient->id)->keys();
    }
}
