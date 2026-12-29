<?php

declare(strict_types=1);

namespace Domain\Machines\Policies;

use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use Domain\Machines\Models\MachineOffer;

/**
 * Only the user who made a line says yes to it.
 */
#[DecidesForUsers]
final readonly class MachineOfferPolicy
{
    public function __construct(private UserActorType $users) {}

    /**
     * Whether the line is the user's own.
     */
    public function update(Actor $actor, MachineOffer $offer): bool
    {
        return $actor->actorId() === $offer->actor_id && $this->users->includes($actor);
    }
}
