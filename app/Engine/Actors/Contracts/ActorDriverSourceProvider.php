<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

/**
 * A domain that keeps the driver some actors run on, beside its own registrations.
 */
interface ActorDriverSourceProvider
{
    /**
     * The sources of actor drivers the domain offers.
     *
     * @return list<class-string<ActorDriverSource>>
     */
    public function actorDriverSources(): array;
}
