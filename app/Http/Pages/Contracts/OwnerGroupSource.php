<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Http\Dto\OwnerGroup;

/**
 * Tells under what the records of an actor stand on a list page, such as the chat it works in.
 */
interface OwnerGroupSource
{
    /**
     * The group of each actor, by the id of the actor; one this source knows nothing about is left out.
     *
     * @param  list<string>  $actorIds
     * @return array<string, OwnerGroup>
     */
    public function groupsOf(array $actorIds): array;
}
