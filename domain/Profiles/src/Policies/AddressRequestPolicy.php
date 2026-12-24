<?php

declare(strict_types=1);

namespace Domain\Profiles\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Profiles\Models\AddressRequest;

/**
 * Who decides about the addresses an agent asks for: a user who manages the profile.
 */
final class AddressRequestPolicy
{
    /**
     * Whether the actor may allow or deny the request.
     */
    public function update(Actor $actor, AddressRequest $request): bool
    {
        return $request->profile->isManagedBy($actor);
    }
}
