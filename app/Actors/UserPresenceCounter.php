<?php

declare(strict_types=1);

namespace App\Actors;

use App\Access\Models\User;
use App\Agents\Status\Contracts\UserPresenceCounter as UserPresencesContract;
use App\Resolvers\Access\UserResolver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * Counts present users from their presence rows with the configured presence window.
 */
final readonly class UserPresenceCounter implements UserPresencesContract
{
    public function __construct(private PresenceWindow $window) {}

    public function freshCountAmong(array $ids, CarbonImmutable $observedAt): int
    {
        if (! $this->hasUserIds($ids)) {
            return 0;
        }

        $resolved = UserResolver::collection(...$ids)->resolve();
        $users = EloquentCollection::make($resolved->all());
        $users->load('presence');

        return $users->filter(fn (User $user) => $user->isPresentAt($observedAt, $this->window))->count();
    }

    /**
     * @param  array<array-key, mixed>  $ids
     *
     * @phpstan-assert-if-true !array{} $ids
     */
    private function hasUserIds(array $ids): bool
    {
        return $ids !== [];
    }
}
