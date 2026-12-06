<?php

declare(strict_types=1);

namespace App\Inboxes\Contracts;

use App\Actors\ActorReference;

/**
 * The inboxes an actor leaves when its right to take part ends, such as when its account is disabled or it is
 * retired; none without a domain that holds such inboxes.
 */
interface DepartingInboxSource
{
    /**
     * @return list<string>
     */
    public function inboxesOf(ActorReference $actor): array;
}
