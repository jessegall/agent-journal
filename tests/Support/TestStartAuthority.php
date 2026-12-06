<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Dtos\PolicyDefinition;
use App\Access\Dtos\StartProfileAuthority;
use App\Agents\Models\Agent;
use App\Profiles\BuiltInAuthorizationCatalogue;
use App\Profiles\Data\ProfileBase;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Enums\ModelTier;
use App\Sessions\Contracts\ProfileRepository;
use Illuminate\Container\Container;
use Tests\Fixtures\Profiles\TestStartPolicy;

/**
 * The authority an agent acts under in a test that sets it by hand: the pinned built-in profile of its kind, with the
 * grants of every policy registered now, as a real start would carry.
 */
final class TestStartAuthority
{
    /**
     * The authority of the agent's own kind, read from the built-in profile it starts with when the agent exists; a
     * main agent otherwise.
     */
    public static function forAgent(string $agentId): StartProfileAuthority
    {
        $key = Agent::query()->whereKey($agentId)->first()?->profile_key;

        if ($key === null) {
            return self::of(ProfileBase::agent());
        }

        $base = array_find(ProfileBase::every(), fn (ProfileBase $base) => $base->key->equals($key));

        if ($base !== null) {
            return self::of($base);
        }

        // A profile the test activated itself acts under its own active revision and grants, as a real start pins it.
        $profiles = Container::getInstance()->make(ProfileRepository::class);

        if (! $profiles->has($key)) {
            return self::of(ProfileBase::agent());
        }

        return new StartProfileAuthority($profiles->snapshotFor($key));
    }

    public static function of(ProfileBase|null $base = null): StartProfileAuthority
    {
        return self::granting(
            $base ?? ProfileBase::agent(),
            Container::getInstance()->make(PolicyCatalogue::class)->grantable(),
        );
    }

    /**
     * The authority of a profile of the kind granting only the given policies' abilities; none grants nothing.
     *
     * @param  list<PolicyDefinition>  $definitions
     */
    public static function granting(ProfileBase $type, array $definitions): StartProfileAuthority
    {

        return new StartProfileAuthority(ProfileSnapshot::from([
            'key' => $type->key,
            'revision' => 1,
            'content' => [
                'base' => $type,
                'instructions' => 'Work as the test asks.',
                'preferredTier' => ModelTier::Inventive,
                'start' => TestStartPolicy::for($type),
                'authorization' => BuiltInAuthorizationCatalogue::for($type, $definitions),
            ],
        ]));
    }
}
