<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Messages\Contracts\MessageHandlingEvent;

/**
 * A reader's grant of a message's work was delivered to it.
 *
 * @deprecated
 */
final readonly class MessageHandlingDelivered implements MessageEvent, MessageHandlingEvent
{
    public function __construct(public string $messageId, public string $readerId) {}
}
