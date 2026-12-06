<?php

declare(strict_types=1);

namespace App\Agents;

use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Actors\Contracts\ActorProvider;
use App\Actors\Exceptions\ActorUnavailable;
use App\Agents\Models\Agent;

/**
 * Agents as actors: an agent that exists and is not retired.
 */
final readonly class AgentActorProvider implements ActorProvider
{
    public function actor(ActorReference $identity): Actor
    {
        return Agent::query()->whereKey(
            $identity->id,
        )->unretired()->firstOr(ActorUnavailable::throwing()->forIdentity($identity));
    }
}
