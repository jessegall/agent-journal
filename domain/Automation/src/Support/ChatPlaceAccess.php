<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ForRecord;
use Domain\Automation\Contracts\PlaceAccess;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * The automations of a chat are seen by who may see the chat, and changed by who may write in it.
 */
#[ForRecord(Inbox::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatPlaceAccess implements PlaceAccess
{
    public function __construct(private ChatApi $chats, private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mayRead(Actor $actor, string $recordId): bool
    {
        return $this->chats->visibleChats($actor, [$recordId])->isNotEmpty();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mayWrite(Actor $actor, string $recordId): bool
    {
        return $this->inboxes->findFirst(InboxFilters::writableBy($actor)->only($recordId))->isDefined();
    }
}
