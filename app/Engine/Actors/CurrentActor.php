<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor as CurrentActorContract;

/**
 * The actor the current request or job acts as. Until sign-in sets the actor, each instance makes one actor with a
 * fresh id and uses it.
 */
final class CurrentActor implements CurrentActorContract
{
    private Actor|null $actor = null;

    /**
     * The actor acting now, a fresh one until another is set.
     */
    public function actor(): Actor
    {
        return $this->actor ??= KeyedActor::fresh();
    }

    /**
     * Acts as the actor given from now on, as a test or a sign-in does.
     */
    public function actAs(Actor $actor): void
    {
        $this->actor = $actor;
    }
}
