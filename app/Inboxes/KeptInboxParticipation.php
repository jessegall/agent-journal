<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Actors\ActorReference;
use App\Inboxes\Contracts\DepartingInboxSource;
use PhpOption\None;
use PhpOption\Option;

/**
 * Without a domain that holds inboxes an actor leaves when its rights go, there is nothing to leave.
 *
 * @deprecated
 */
final readonly class KeptInboxParticipation implements DepartingInboxSource
{
    public function departureOf(ActorReference $actor): Option
    {
        return None::create();
    }
}
