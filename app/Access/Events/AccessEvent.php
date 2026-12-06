<?php

declare(strict_types=1);

namespace App\Access\Events;

use App\Access\AccessEntity;
use App\States\Contracts\Events\Event;

/**
 * A fact about users and their grants: every event of that subject implements it, so a listener typed on it receives them
 * all.
 */
interface AccessEvent extends AccessEntity, Event
{
    public string $grantId { get; }
}
