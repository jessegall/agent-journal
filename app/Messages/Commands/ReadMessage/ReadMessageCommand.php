<?php

declare(strict_types=1);

namespace App\Messages\Commands\ReadMessage;

use App\Messages\MessageCommand;
use App\Messages\ShownMessage;

/**
 * Reads one message of an inbox the actor is attached to and records the read.
 *
 * @extends MessageCommand<ShownMessage>
 *
 * @deprecated
 */
final readonly class ReadMessageCommand extends MessageCommand
{
    public function __construct(public string $inboxId, public string $messageId) {}
}
