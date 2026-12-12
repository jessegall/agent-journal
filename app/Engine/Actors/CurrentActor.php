<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Exceptions\ActorMissing;
use PhpOption\Option;

/**
 * The actor the current request or job acts as. Until sign-in sets the actor, each instance makes one actor with a
 * fresh id and uses it.
 */
final class CurrentActor implements Contracts\CurrentActor
{
    private Actor|null $actor = null;

    /**
     * The actor acting now; refused while none acts.
     */
    public function actor(): Actor
    {
        return $this->actor ?? throw ActorMissing::nobodyActing();
    }

    public function acting(): Option
    {
        return Option::fromValue($this->actor);
    }

    /**
     * Acts as the actor given from now on, as a test or a sign-in does.
     */
    public function actAs(Actor $actor): void
    {
        $this->actor = $actor;
    }
}
