<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

/**
 * A domain that offers projects to choose from.
 */
interface ProjectChoiceSourceProvider
{
    /**
     * The class that gives the projects to choose from.
     *
     * @return class-string<ProjectChoiceSource>
     */
    public function projectChoiceSource(): string;
}
