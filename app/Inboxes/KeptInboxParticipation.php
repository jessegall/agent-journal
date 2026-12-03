<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Actors\ActorReference;
use App\Inboxes\Contracts\DepartingInboxes;

/**
 * Without a domain that holds inboxes an actor leaves when its rights go, there is nothing to leave.
 */
final readonly class KeptInboxParticipation implements DepartingInboxes
{
    public function inboxesOf(ActorReference $actor): array
    {
        return [];
    }
}
