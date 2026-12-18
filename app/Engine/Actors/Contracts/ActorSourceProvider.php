<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

/**
 * A domain that keeps actors.
 */
interface ActorSourceProvider
{
    /**
     * The sources of actors the domain offers.
     *
     * @return list<class-string<ActorSource>>
     */
    public function actorSources(): array;
}
