<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScopeIndexes;

use Illuminate\Database\Eloquent\Collection;

/**
 * Two queries of packages: one by carrier that no index serves, one by owner that the owner index serves.
 */
final class PackageQueue
{
    /**
     * @return Collection<int, Package>
     */
    public function waitingFor(string $carrierId): Collection
    {
        return Package::query()->ofCarrier($carrierId)->undelivered()->newestFirst()->get();
    }

    /**
     * @return Collection<int, Package>
     */
    public function ownedBy(string $ownerId): Collection
    {
        return Package::query()->ofOwner($ownerId)->newestFirst()->get();
    }
}
