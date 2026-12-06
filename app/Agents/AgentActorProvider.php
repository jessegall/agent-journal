<?php

declare(strict_types=1);

namespace App\Agents;

use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Actors\Contracts\ActorProvider;
use App\Actors\Exceptions\ActorUnavailable;
use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Agents as actors: an agent that exists and is not retired.
 */
final readonly class AgentActorProvider implements ActorProvider
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentResolver $agent,

    ) {}

    public function actor(ActorReference $identity): Actor
    {
        $unavailable = ActorUnavailable::forIdentity($identity);

        return $this->agent->unretiredWithId($identity->id)->refusing($unavailable)->one()->resolve();
    }
}
