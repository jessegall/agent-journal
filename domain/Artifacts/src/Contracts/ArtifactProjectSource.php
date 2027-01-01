<?php

declare(strict_types=1);

namespace Domain\Artifacts\Contracts;

use App\Engine\Actors\Contracts\Actor;

/**
 * Gives the name a project goes by, for artifacts made for one.
 */
interface ArtifactProjectSource
{
    /**
     * The names by their keys of those of the projects with the keys that there are.
     *
     * @param  list<string>  $keys
     * @return array<string, string>
     */
    public function names(array $keys): array;

    /**
     * Those of the projects with the keys whose settings the actor may change.
     *
     * @param  Actor  $actor
     * @param  list<string>  $keys  no more than one query may give
     * @return list<string>
     */
    public function managedAmong(Actor $actor, array $keys): array;
}
