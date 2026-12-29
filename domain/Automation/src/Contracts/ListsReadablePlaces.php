<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Actors\Contracts\Actor;

/**
 * Selects the places an actor may read among several records at once.
 */
interface ListsReadablePlaces extends PlaceAccess
{
    /**
     * The records among them the actor may read in.
     *
     * @param  Actor  $actor
     * @param  list<string>  $recordIds
     * @return list<string>
     */
    public function readableAmong(Actor $actor, array $recordIds): array;
}
