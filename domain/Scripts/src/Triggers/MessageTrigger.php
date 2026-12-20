<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Scripts\Contracts\ScriptTrigger;

/**
 * Something that happened to a message, for the members of its inbox.
 */
abstract readonly class MessageTrigger implements ScriptTrigger
{
    public function __construct(protected InboxesApi $inboxes) {}

    /**
     * The message while the actor is a member of its inbox.
     */
    final protected static function messageFor(string $inboxId, string $messageId, Actor $actor): MessageFilters
    {
        return MessageFilters::inInbox($inboxId)->forActor($actor)->only($messageId);
    }
}
