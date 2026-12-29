<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

/**
 * An inbox was taken out of the archive.
 */
final readonly class InboxUnarchived extends InboxUpdated implements InboxArchiveEvent
{
    /**
     * @param  string  $inboxId
     * @param  list<string>  $memberActorIds  the actors in the inbox, who see it among theirs again
     */
    public function __construct(string $inboxId, public array $memberActorIds = [])
    {
        parent::__construct($inboxId);
    }
}
