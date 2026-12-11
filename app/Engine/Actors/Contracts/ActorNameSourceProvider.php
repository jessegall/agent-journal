<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

/**
 * A domain that has the names of some actors, beside its own registrations.
 */
interface ActorNameSourceProvider
{
    /**
     * The sources of actor names the domain offers.
     *
     * @return list<class-string<ActorNameSource>>
     */
    public function actorNameSources(): array;
}
