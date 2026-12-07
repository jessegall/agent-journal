<?php

declare(strict_types=1);

namespace App\Actors;

use App\Agents\Status\Contracts\UserPresenceCounter as UserPresencesContract;
use App\Resolvers\Access\UserResolver;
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
        if (! $this->hasUserIds($ids)) {
            return 0;
        }

        return UserResolver::countPresentAmong($ids, $observedAt, $this->window)->resolve();
    }

    /**
     * @param  array<array-key, mixed>  $ids
     *
     * @phpstan-assert-if-true !array{} $ids
     */
    private function hasUserIds(array $ids): bool
    {
        return ! ($ids === []);
    }
}
