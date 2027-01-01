<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\ActorOriginSource;
use App\Engine\Actors\Dto\ActorOrigin;
use Override;

/**
 * A source of origins whose answers a test sets; it knows nobody until one is set.
 */
final class KnownOrigins implements ActorOriginSource
{
    /**
     * The origins the source gives, by the actor's id.
     *
     * @var array<string, ActorOrigin>
     */
    public static array $origins = [];

    #[Override]
    public function originsOf(array $actorIds): array
    {
        return array_intersect_key(self::$origins, array_flip($actorIds));
    }

    #[Override]
    public function actorIdsFromElsewhere(): array
    {
        return array_keys(self::$origins);
    }

    #[Override]
    public function isAnyFromElsewhere(): bool
    {
        return self::$origins !== [];
    }
}
