<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Models\Message;
use Domain\Scripts\Dto\MessageReadPayload;
use Override;

/**
 * A message read in a chat. A script reads it only for a member of that chat.
 */
final readonly class MessageReadTrigger extends MessageTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'MessageRead';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function source(): string
    {
        return MessageRead::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): string
    {
        return MessageReadPayload::class;
    }

    /**
     * {@inheritDoc}
     *
     * @param  MessageRead  $occurrence
     */
    #[Override]
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        $read = self::messageFor($occurrence->inboxId, $occurrence->messageId, $actor);

        return Option::fromValue($this->inboxes->messageHeaders($read)->first())
            ->map(MessageReadPayload::ofMessage(?, $occurrence->readerId));
    }
}
