<?php

declare(strict_types=1);

namespace App\Events\Messages;

use App\Support\ActorReference;

/**
 * A reader claimed a message: it alone handles it, while other members may still read it.
 */
final readonly class MessageClaimed implements MessageWorkGranted
{
    public function __construct(public string $messageId, public string $inboxId, public ActorReference $reader) {}
}
