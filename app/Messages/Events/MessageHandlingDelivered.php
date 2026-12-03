<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Messages\Contracts\MessageHandlingEvent;

/**
 * A reader's grant of a message's work was delivered to it.
 */
final readonly class MessageHandlingDelivered implements MessageEvent, MessageHandlingEvent
{
    use DefersUntilCommit;

    public function __construct(public string $messageId, public string $readerId) {}
}
