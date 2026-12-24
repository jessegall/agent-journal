<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

use App\Engine\Actors;
use App\Engine\Actors\Dto\ActorOrigin;
use Illuminate\Container\Attributes\Bind;

/**
 * Reads which actors come from another journal, from the enabled domains that let them in.
 */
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
}
