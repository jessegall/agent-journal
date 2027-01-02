<?php

declare(strict_types=1);

namespace Domain\Memory\Http;

use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Closure;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatRecordSource;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Memory\Events\MemoryEvent;
use Domain\Memory\Models\Memory;
use Override;

/**
 * The memories of a chat: those of the agents in it.
 */
#[ForRecord(Memory::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatMemorySource implements ChatRecordSource
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordIdsIn(string $inboxId, Closure $dockedIds): array
    {
        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($inboxId), new ActorIds());
        $memories = Memory::query()->forActors($memberIds);
        $ids = $memories->heaviestFirst()->limit(self::LIMIT)->pluck('id')->map(strval(...));

        return $ids->concat($dockedIds())->unique()->sortDesc()->take(self::LIMIT)->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function arrivalEventsIn(string $inboxId): array
    {
        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($inboxId), new ActorIds());
        $actors = array_map(RecordReference::toActor(...), $memberIds);

        return [
            DataResolver::broadcastNameAt(InboxEvent::class, RecordReference::to(Inbox::class, $inboxId)),
            ...DataResolver::broadcastNamesAt([MemoryEvent::class], $actors),
        ];
    }
}
