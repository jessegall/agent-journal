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
     * The names by their keys of the projects there are.
     *
     * @return array<string, string>
     */
    public function names(): array;

    /**
     * Whether the actor may change the settings of the project with the key.
     */
    public function isManagedBy(Actor $actor, string $key): bool;
}
