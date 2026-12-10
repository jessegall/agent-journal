<?php

declare(strict_types=1);

namespace App\Inboxes\Contracts;

use App\Actors\ActorReference;
use App\Bus\Command;
use PhpOption\Option;

/**
 * How an actor leaves the inboxes a domain holds when its right to take part ends, such as when its account is
 * disabled or it is retired: the domain's command that leaves them, none without a domain that holds such inboxes.
 *
 * @deprecated
 */
interface DepartingInboxSource
{
    /**
     * @return Option<Command<mixed>>
     */
    public function departureOf(ActorReference $actor): Option;
}
