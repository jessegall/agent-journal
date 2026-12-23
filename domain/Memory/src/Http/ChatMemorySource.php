<?php

declare(strict_types=1);

namespace Domain\Memory\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatRecordSource;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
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
    public function recordIdsIn(string $inboxId): array
    {
        $memories = Memory::query()->forActors($this->membersOf($inboxId));
        $ids = $memories->heaviestFirst()->pluck('id')->all();

        return array_map(strval(...), array_values($ids));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function additionEventsIn(string $inboxId): array
    {
        $actors = array_map(
            static fn (string $actorId): RecordReference => new RecordReference('actor', $actorId),
            $this->membersOf($inboxId),
        );

        return DataResolver::broadcastNamesAt([MemoryEvent::class], $actors);
    }

    /**
     * The actors in the chat; empty for a chat that is gone.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function membersOf(string $inboxId): array
    {
        $filters = InboxFilters::all()->withMembers()->only($inboxId);
        $inbox = $this->inboxes->findMany($filters)->get($inboxId);

        return Option::fromValue($inbox)
            ->map(static fn (InboxContract $record): array => $record->memberActorIds())
            ->getOrElse([]);
    }
}
