<?php

declare(strict_types=1);

namespace App\Inboxes\Events;

use App\Actors\ActorReference;

/**
 * An actor was attached to an inbox.
 *
 * @deprecated
 */
final readonly class InboxJoined implements InboxEvent
{
    public function __construct(public string $inboxId, public ActorReference $actor) {}
}
