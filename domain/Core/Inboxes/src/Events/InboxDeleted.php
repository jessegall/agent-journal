<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * An inbox was removed, with its members, messages and uploads.
 */
final readonly class InboxDeleted implements InboxEvent, RecordDeletedEvent
{
    /**
     * @param  string  $inboxId
     * @param  list<string>  $memberActorIds  the actors that were in the inbox
     */
    public function __construct(
        public string $inboxId,
        public array $memberActorIds,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletedRecord(): RecordReference
    {
        return RecordReference::to(Inbox::class, $this->inboxId);
    }
}
