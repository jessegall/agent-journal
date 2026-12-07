<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * An actor took their pin off a message.
 */
final readonly class MessagePinRemoved implements ChatEvent
{
    use DefersUntilCommit;

    public function __construct(public string $pinId, public string $messageId) {}
}
