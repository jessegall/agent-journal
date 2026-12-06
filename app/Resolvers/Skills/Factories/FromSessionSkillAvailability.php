<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Factories;

use App\Agents\Models\AgentSession;
use App\Resolvers\Skills\ProfileSkillAvailabilityResolver;

/**
 * Makes the resolver of what the profile a session was started with may be given, for
 * #[Resolver(factory: FromSessionSkillAvailability::class)] on a resolver made from a session.
 */
final readonly class FromSessionSkillAvailability
{
    public function __invoke(AgentSession $session): ProfileSkillAvailabilityResolver
    {
        $key = $session->profile_key;

        return ProfileSkillAvailabilityResolver::forProfile($key);
    }
}
