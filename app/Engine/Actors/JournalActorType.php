<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Attributes\ActorKey;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorType;
use Override;

/**
 * The journal itself, as a type of actor beside the users and the agents.
 */
#[ActorKey('Journal')]
final readonly class JournalActorType implements ActorType
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function includes(Actor $actor): bool
    {
        return JournalActor::hasId($actor->actorId());
    }
}
