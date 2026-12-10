<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Contracts;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Exceptions\ActorUnavailable;
use App\Deprecated\Actors\Contracts\Actor;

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
