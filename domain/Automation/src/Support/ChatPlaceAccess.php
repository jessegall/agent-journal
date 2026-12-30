<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\Ids;
use App\Engine\Domains\PageMemory;
use App\Engine\Records\Attributes\ForRecord;
use Domain\Automation\Contracts\ListsPlaceWriters;
use Domain\Automation\Contracts\ListsReadablePlaces;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * The automations of a chat are seen by who may see the chat, and changed by who may write in it.
 */
#[ForRecord(Inbox::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatPlaceAccess implements ListsPlaceWriters, ListsReadablePlaces
{
    public function __construct(private InboxesApi $inboxes, private PageMemory $page) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mayRead(Actor $actor, string $recordId): bool
    {
        return $this->isAmong(InboxFilters::visibleTo($actor), $actor, $recordId, 'read');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readableAmong(Actor $actor, array $recordIds): array
    {
        return $this->inboxes->findMany(InboxFilters::visibleTo($actor)->only($recordIds), new Ids());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mayWrite(Actor $actor, string $recordId): bool
    {
        return $this->isAmong(InboxFilters::writableBy($actor), $actor, $recordId, 'write');
    }

    /**
     * Whether the chat is among those the actor may use this way, asked once for all automations of a page.
     */
    private function isAmong(InboxFilters $chats, Actor $actor, string $recordId, string $use): bool
    {
        return $this->page->remember(
            self::class."{$use} {$actor->actorId()} {$recordId}",
            fn (): bool => $this->inboxes->exists($chats->only($recordId)),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writersAmong(string $recordId, array $actorIds): array
    {
        $filters = InboxMemberFilters::inInbox($recordId)->writersAmong($actorIds)->limit(count($actorIds));

        return $this->inboxes->findMembers($filters)->pluck('actorId')->values()->all();
    }
}
