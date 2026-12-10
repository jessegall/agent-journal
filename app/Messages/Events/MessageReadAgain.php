<?php

declare(strict_types=1);

namespace App\Messages\Events;

/**
 * A reader read a message it had read before.
 *
 * @deprecated
 */
final readonly class MessageReadAgain implements MessageEvent
{
    public function __construct(public string $messageId, public string $readerId) {}
}
