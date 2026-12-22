<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Data\RequestActorData;

/** Describes an actor of a type the source knows. */
interface RequestActorSource
{
    /**
     * What a request shows of the actor; none for an actor of another type.
     *
     * @param  Actor  $actor
     * @return Option<RequestActorData>
     */
    public function describe(Actor $actor): Option;
}
