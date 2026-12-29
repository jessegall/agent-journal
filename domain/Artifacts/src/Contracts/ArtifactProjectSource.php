<?php

declare(strict_types=1);

namespace Domain\Artifacts\Contracts;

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
}
