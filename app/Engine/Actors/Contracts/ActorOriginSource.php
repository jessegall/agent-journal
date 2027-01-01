<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

use App\Engine\Actors\Dto\ActorOrigin;

/**
 * Gives the origin of the actors that come from another journal.
 */
interface ActorOriginSource
{
    /**
     * The origin of each actor that comes from elsewhere, by its id; one this source does not know is left out.
     *
     * @param  list<string>  $actorIds
     * @return array<string, ActorOrigin>
     */
    public function originsOf(array $actorIds): array;

    /**
     * The ids of every actor that comes from elsewhere.
     *
     * @return list<string>
     */
    public function actorIdsFromElsewhere(): array;

    /**
     * Whether any actor comes from elsewhere, answered without reading who.
     */
    public function isAnyFromElsewhere(): bool;
}
