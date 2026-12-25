<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Contracts\ProjectFinder;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Tasks\Exceptions\TaskRefused;

/**
 * Finds the project a task goes to.
 */
final readonly class TaskProjectFinder
{
    public function __construct(private ProjectFinder $projects) {}

    /**
     * The id of the project of the name, or of the one that holds its folder; none for the choice of no project.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public function named(string $name): Option
    {
        if ($name === ProjectRecords::NO_PROJECT) {
            return new None();
        }

        return new Some($this->projects->idNamed($name)->getOrThrow(TaskRefused::projectGone()));
    }
}
