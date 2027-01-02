<?php

declare(strict_types=1);

namespace Domain\Questions\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ForRecord;
use Closure;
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
    public function recordIdsIn(string $inboxId, Closure $dockedIds): array
    {
        $ids = Question::query()->inInbox($inboxId)->latest('id')->limit(self::LIMIT)->pluck('id');

        return $ids->concat($dockedIds())->unique()->sortDesc()->take(self::LIMIT)->values()->all();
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
