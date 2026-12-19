<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Scripts\Contracts\ScriptTrigger;
use Override;

/**
 * Something that happened to a message, for the members of its inbox.
 */
abstract readonly class MessageTrigger implements ScriptTrigger
{
    public function __construct(protected InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public static function domain(): string
    {
        return InboxesDomain::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function recipients(): array
    {
        return ['Agent', 'User'];
    }

    /**
     * The message while the actor is a member of its inbox.
     */
    final protected static function messageFor(string $inboxId, string $messageId, Actor $actor): MessageFilters
    {
        return MessageFilters::inInbox($inboxId)->forActor($actor)->only($messageId);
    }
}
