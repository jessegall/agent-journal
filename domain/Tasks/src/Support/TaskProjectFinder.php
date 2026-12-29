<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Contracts\ProjectFinder;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Tasks\Exceptions\TaskRefused;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the project a task goes to.
 */
#[Scoped]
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

    /**
     * The id of the named project to move the tasks of another one to; none for no project, and refused when it is the
     * one they leave.
     *
     * @param  string  $name
     * @param  string  $leftProjectId
     * @return Option<string>
     */
    public function besides(string $name, string $leftProjectId): Option
    {
        $project = $this->named($name);

        if ($project->select($leftProjectId)->isDefined()) {
            throw TaskRefused::projectGone();
        }

        return $project;
    }
}
