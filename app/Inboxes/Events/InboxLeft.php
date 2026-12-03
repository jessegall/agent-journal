<?php

declare(strict_types=1);

namespace App\Inboxes\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;

/**
 * An actor was detached from an inbox.
 */
final readonly class InboxLeft implements InboxEvent
{
    use DefersUntilCommit;

    public function __construct(public string $inboxId, public ActorReference $actor) {}
}
