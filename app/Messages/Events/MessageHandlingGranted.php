<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Actors\ActorReference;
use App\Messages\Contracts\MessageHandlingEvent;
use App\Messages\Contracts\MessageWorkGranted;

/**
 * A reader was granted the work of a message beside any other participating readers.
 *
 * @deprecated
 */
final readonly class MessageHandlingGranted implements MessageEvent, MessageHandlingEvent, MessageWorkGranted
{
    public function __construct(public string $messageId, public string $inboxId, public ActorReference $reader) {}
}
