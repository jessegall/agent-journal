<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Options\Option;
use Domain\Projects;
use Illuminate\Container\Attributes\Bind;

/**
 * Finds the project a user or an agent names.
 */
#[Bind(Projects\Support\ProjectFinder::class)]
interface ProjectFinder
{
    /**
     * The id of the project with the name, the number or the id, or of the one that holds its folder; none when there is
     * no such project.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public function idNamed(string $name): Option;
}
