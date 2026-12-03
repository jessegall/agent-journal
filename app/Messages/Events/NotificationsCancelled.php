<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;

/**
 * Receipts were taken from a recipient because it lost access to their targets, so what its open views show may no
 * longer be its to see. It names the recipient and nothing it saw.
 */
final readonly class NotificationsCancelled implements MessageEvent
{
    use DefersUntilCommit;

    public function __construct(public ActorReference $recipient) {}
}
