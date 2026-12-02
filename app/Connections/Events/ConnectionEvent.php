<?php

declare(strict_types=1);

namespace App\Connections\Events;

use App\States\Contracts\Events\Event;
use DateTimeImmutable;

/**
 * A fact about one project, at the moment it happened: every event of that subject implements it, so a listener typed
 * on it receives them all.
 */
interface ConnectionEvent extends Event
{
    public string $projectId { get; }

    public DateTimeImmutable $occurredAt { get; }
}
