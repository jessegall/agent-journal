<?php

declare(strict_types=1);

namespace Domain\Books\Support;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Books\Exceptions\BookRefused;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectFinder;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\ProjectFilters;

/**
 * Finds the project a book is about.
 */
final readonly class BookProjectFinder
{
    public function __construct(
        private ProjectFinder $finder,
        private ProjectsApi $projects,
        private WorkingProjectReader $workingProjects,
        private DriverRunStore $runs,
    ) {}

    /**
     * The project that is named; refused when there is none.
     */
    public function named(string $name): ProjectContract
    {
        return $this->finder->idNamed($name)
            ->flatMap($this->projects->findById(...))
            ->getOrThrow(BookRefused::projectGone());
    }

    /**
     * The project the actor works in; for an agent at rest the one whose folder it holds, or else that of its last run.
     *
     * @param  string  $actorId
     * @return Option<ProjectContract>
     */
    public function ofWork(string $actorId): Option
    {
        return $this->workingProjects->projectOf($actorId)
            ->orElse($this->heldBy($actorId))
            ->orElse($this->ofLastRun($actorId))
            ->flatMap($this->projects->findById(...));
    }

    /**
     * The id of the project whose folder the agent holds, the one it chose last; none for one that holds none.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    private function heldBy(string $actorId): Option
    {
        return $this->workingProjects->checkoutOf($actorId)
            ->map(ProjectFilters::holdingCheckout(...))
            ->flatMap($this->projects->findFirst(...))
            ->map(static fn (ProjectContract $project): string => $project->id);
    }

    /**
     * The id of the project the agent worked in last; none when that is not certain.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    private function ofLastRun(string $actorId): Option
    {
        return $this->runs->findFirst(DriverRunFilters::newestOfActors([$actorId]))
            ->flatMap($this->workingProjects->projectOfRun(...));
    }
}
