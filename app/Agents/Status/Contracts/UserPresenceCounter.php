<?php

declare(strict_types=1);

namespace App\Agents\Status\Contracts;

use Carbon\CarbonImmutable;

/**
 * The users' presence rows, for the owner of users: how many of the named users are present at an observation time.
 */
interface UserPresenceCounter
{
    /**
     * Counts, in one query, the named users whose heartbeat plus the presence window is strictly later than the time.
     *
     * @param  list<string>  $userIds
     */
    public function freshCountAmong(array $userIds, CarbonImmutable $observedAt): int;
}
