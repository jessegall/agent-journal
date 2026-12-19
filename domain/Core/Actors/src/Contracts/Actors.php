<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use Domain\Core\Actors\ActorFilters;
use Domain\Core\Actors\ActorsApi;
use Illuminate\Container\Attributes\Bind;

/**
 * The actors as other domains reach them.
 *
 * @extends ResourceApi<ActorContract, ActorFilters>
 */
#[Bind(ActorsApi::class)]
interface Actors extends ResourceApi
{
    /**
     * Creates an actor, which has no name yet.
     */
    public function create(): ActorContract;

    /**
     * Gives the actor the name it goes by.
     */
    public function rename(string $actorId, string $name): void;
}
