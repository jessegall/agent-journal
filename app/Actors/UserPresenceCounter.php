<?php

declare(strict_types=1);

namespace App\Actors;

use App\Agents\Status\Contracts\UserPresenceCounter as UserPresencesContract;
use App\Resolvers\Sessions\UserPresenceResolver;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;

/**
 * Counts present users from their presence rows with the configured presence window.
 */
final readonly class UserPresenceCounter implements UserPresencesContract
{
    public function __construct(
        private PresenceWindow $window,
        #[Resolver]
        private UserPresenceResolver $userPresenceResolver,
    ) {}

    public function freshCountAmong(array $ids, CarbonImmutable $observedAt): int
    {
        if ($ids === []) {
            return 0;
        }

        return $this->userPresenceResolver->countFreshAmong($observedAt, $this->window, $ids)->resolve();
    }
}
