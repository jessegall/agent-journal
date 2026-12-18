<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScopeForNames;

use App\Engine\Domains\Contracts\DomainApi;

/**
 * A domain API with a read named of and one named for.
 */
final class ShelvesApi implements DomainApi
{
    /**
     * @return list<string>
     */
    public function ofRoom(string $roomId): array
    {
        return [$roomId];
    }

    /**
     * @return list<string>
     */
    public function forOwner(string $ownerId): array
    {
        return [$ownerId];
    }
}
