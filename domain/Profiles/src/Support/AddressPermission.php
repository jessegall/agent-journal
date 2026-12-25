<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;

/**
 * Who opens addresses of a profile without a request: a user, and an agent when every profile that holds it allows that.
 */
final readonly class AddressPermission
{
    public function __construct(private AgentAccessReader $access) {}

    /**
     * Whether the actor opens addresses itself; an agent on no profile does not.
     */
    public function includes(Actor $actor): bool
    {
        if (new UserActorType()->includes($actor)) {
            return true;
        }

        return $this->access->accessOf($actor->actorId())->canOpenAddresses();
    }
}
