<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

/**
 * The actor the current request or job acts as.
 */
interface CurrentActor
{
    /**
     * The actor the journal acts as now.
     */
    public function actor(): Actor;

    /**
     * Acts as the actor given from now on, as a test or a sign-in does.
     */
    public function actAs(Actor $actor): void;
}
