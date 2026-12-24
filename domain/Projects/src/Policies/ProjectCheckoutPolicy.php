<?php

declare(strict_types=1);

namespace Domain\Projects\Policies;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use Domain\Projects\Models\ProjectCheckout;

/**
 * The folder an agent works in is changed by the user that agent works for.
 */
final readonly class ProjectCheckoutPolicy
{
    public function __construct(private ActorUserReader $users) {}

    /**
     * Whether the actor may move the agent to another folder of the project.
     */
    public function update(Actor $actor, ProjectCheckout $checkout): bool
    {
        return $this->users->manages($actor, $checkout->actor_id);
    }
}
