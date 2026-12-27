<?php

declare(strict_types=1);

namespace Domain\Questions\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ForRecord;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatRecordSource;
use Domain\Questions\Models\Question;
use Override;

/**
 * The questions of a chat: those put in it.
 */
#[ForRecord(Question::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatQuestionSource implements ChatRecordSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordIdsIn(string $inboxId): array
    {
        return Question::query()->inInbox($inboxId)->latest('id')->limit(self::LIMIT)->pluck('id')->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function arrivalEventsIn(string $inboxId): array
    {
        return [];
    }
}
