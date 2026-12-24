<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Scripts\Attributes\TriggeredBy;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Dto\MessageReadPayload;
use Override;

/**
 * A message read in a chat. A script reads it only for a member of that chat.
 */
#[TriggeredBy(MessageRead::class, 'Agent', 'User')]
#[WordOf(InboxesDomain::class, 'MessageRead', MessageReadPayload::class)]
final readonly class MessageReadTrigger extends MessageTrigger
{
    /**
     * {@inheritDoc}
     *
     * @param  MessageRead  $occurrence
     */
    #[Override]
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        $read = self::messageFor($occurrence->inboxId, $occurrence->messageId, $actor);

        return Option::fromValue($this->inboxes->findMessages($read, new MessageHeaders())->first())
            ->map(MessageReadPayload::ofMessage(?, $occurrence->readerId));
    }
}
