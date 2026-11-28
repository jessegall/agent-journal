<?php

declare(strict_types=1);

namespace App\Events\Messages;

use App\Support\ActorReference;

/**
 * A reader was granted the work of a message beside any other participating readers.
 */
final readonly class MessageHandlingGranted implements MessageWorkGranted
{
    public function __construct(public string $messageId, public string $inboxId, public ActorReference $reader) {}
}
