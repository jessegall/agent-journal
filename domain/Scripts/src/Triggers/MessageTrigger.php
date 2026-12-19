<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Scripts\Contracts\ScriptTrigger;
use Override;

/**
 * Something that happened to a message, for the members of its inbox.
 */
abstract readonly class MessageTrigger implements ScriptTrigger
{
    public function __construct(private InboxesApi $inboxes) {}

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
     * The message when the actor is a member of its inbox; none for any other actor and for a message that is gone.
     *
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  Actor  $actor
     * @return Option<MessageResource>
     */
    final protected function messageShownTo(string $inboxId, string $messageId, Actor $actor): Option
    {
        return $this->inboxes
            ->memberInboxOf($actor, $inboxId)
            ->flatMap(fn (): Option => $this->inboxes->findMessage($messageId));
    }
}
