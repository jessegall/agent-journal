<?php

declare(strict_types=1);

namespace App\Actors;

use App\Resolvers\Access\UserResolver;
use App\Agents\Status\Contracts\UserPresenceCounter as UserPresencesContract;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;

/**
 * Counts present users from their presence rows with the configured presence window.
 */
final readonly class UserPresenceCounter implements UserPresencesContract
{
    public function __construct(

        // ----------[ Resolvers ]----------


        // ----------[ Dependencies ]----------

        private PresenceWindow $window,

    ) {}

    public function freshCountAmong(array $ids, CarbonImmutable $observedAt): int
    {
        if ($ids === []) {
            return 0;
        }

        return UserResolver::countPresentAmong($ids, $observedAt, $this->window)->resolve();
    }
}
