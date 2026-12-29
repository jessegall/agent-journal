<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Options\Option;
use App\Http\Data\CreationOptionData;
use Domain\Projects;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the project a user or an agent names, and gives those they can choose.
 */
#[Scoped]
#[Bind(Projects\Support\ProjectFinder::class)]
interface ProjectFinder
{
    /**
     * The id of the project that is named by its id, or of the one that holds its folder; none when there is no such
     * project.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public function idNamed(string $name): Option;

    /**
     * Each project as a choice of a form or a filter, the newest first.
     *
     * @return list<CreationOptionData>
     */
    public function choices(): array;
}
