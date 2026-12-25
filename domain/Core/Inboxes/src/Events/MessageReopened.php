<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An actor opened a message it had read before.
 */
final readonly class MessageReopened implements BusMessage
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public string $readerId,
    ) {}
}
