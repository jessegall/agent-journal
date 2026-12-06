<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Resolvers\Sessions\UserPresenceResolver;
use App\Sessions\Models\UserPresence;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;

/**
 * A class that declares no scope for its presence: its command carries no presence id, only the user the presence
 * belongs to, so the presence of that user is read.
 */
final readonly class PresenceOfPickedUser
{
    /**
     * @param  UserPresenceResolver<Option<UserPresence>>  $presence
     */
    public function __construct(
        #[ResolvesAs(ModelResolver::OPTION)]
        private UserPresenceResolver $presence,
    ) {}

    public function hasPresence(): bool
    {
        return $this->presence->exists();
    }
}
