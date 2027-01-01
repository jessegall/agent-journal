<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

use App\Engine\Actors;
use App\Engine\Actors\Dto\ActorOrigin;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads which actors come from another journal, from the enabled domains that let them in.
 */
#[Scoped]
#[Bind(Actors\ActorOriginReader::class)]
interface ActorOriginReader
{
    /**
     * The origin of each actor that comes from elsewhere, by its id; one that belongs here is left out.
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
