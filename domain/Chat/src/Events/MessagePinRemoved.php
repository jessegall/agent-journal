<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * An actor took their pin off a message.
 *
 * @deprecated
 */
final readonly class MessagePinRemoved implements ChatEvent
{
    public function __construct(public string $pinId, public string $messageId) {}
}
