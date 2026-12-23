<?php

declare(strict_types=1);

namespace Domain\Memory\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ForRecord;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatRecordSource;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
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
        $filters = InboxFilters::all()->withMembers()->only($inboxId);
        $members = $this->inboxes->findMany($filters)->get($inboxId)?->memberActorIds() ?? [];
        $memories = Memory::query()->forActors($members);

        return $memories->heaviestFirst()->pluck('id')->all();
    }
}
