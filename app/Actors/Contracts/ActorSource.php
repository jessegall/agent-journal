<?php

declare(strict_types=1);

namespace App\Actors\Contracts;

use App\Actors\ActorReference;
use App\Actors\Exceptions\ActorUnavailable;

/**
 * Finds the actor an identity names, through the provider registered for its type.
 *
 * @deprecated
 */
interface ActorSource
{
    /**
     * @throws ActorUnavailable when the actor is missing, retired or not allowed; all read the same
     */
    public function get(ActorReference $identity): Actor;
}
