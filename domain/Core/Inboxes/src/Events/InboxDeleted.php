<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * An inbox was removed, with its members, messages and uploads.
 */
final readonly class InboxDeleted implements InboxEvent
{
    /**
     * @param  string  $inboxId
     * @param  list<string>  $memberActorIds  the actors that were in the inbox
     */
    public function __construct(
        public string $inboxId,
        public array $memberActorIds,
    ) {}
}
