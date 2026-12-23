<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use Domain\Profiles\Models\Profile;

/**
 * Who opens addresses of a profile without a request: a user, and an agent when every profile that holds it allows that.
 */
final readonly class AddressPermission
{
    public function __construct(private HoldingProfiles $profiles) {}

    /**
     * Whether the actor opens addresses itself; an agent on no profile does not.
     */
    public function includes(Actor $actor): bool
    {
        if (new UserActorType()->includes($actor)) {
            return true;
        }

        $holding = $this->profiles->holding($actor->actorId());

        return $holding !== [] && self::isAllowedByEvery($holding);
    }

    /**
     * Whether every one of the profiles lets its agents open addresses.
     *
     * @param  list<Profile>  $profiles
     * @return bool
     */
    private static function isAllowedByEvery(array $profiles): bool
    {
        return array_all($profiles, static fn (Profile $profile): bool => $profile->access->canOpenAddresses);
    }
}
