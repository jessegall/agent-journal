<?php

declare(strict_types=1);

namespace App\Inboxes\Events;

use App\Support\ActorReference;

/**
 * An actor was detached from an inbox.
 */
final readonly class InboxLeft implements InboxEvent
{
    public function __construct(public string $inboxId, public ActorReference $actor) {}
}
