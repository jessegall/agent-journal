<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;
use App\Messages\Contracts\MessageWorkGranted;

/**
 * A reader claimed a message: it alone handles it, while other members may still read it.
 */
final readonly class MessageClaimed implements MessageEvent, MessageWorkGranted
{
    use DefersUntilCommit;

    public function __construct(public string $messageId, public string $inboxId, public ActorReference $reader) {}
}
