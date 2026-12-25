<?php

declare(strict_types=1);

namespace Domain\Books\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Books\Exceptions\BookRefused;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectFinder;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Contracts\WorkingProjectReader;

/**
 * Finds the project a book is about.
 */
final readonly class BookProjectFinder
{
    public function __construct(
        private ProjectFinder $finder,
        private ProjectsApi $projects,
        private WorkingProjectReader $workingProjects,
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
     * The project the actor works in, if any.
     *
     * @param  Actor  $actor
     * @return Option<ProjectContract>
     */
    public function ofWork(Actor $actor): Option
    {
        return $this->workingProjects->projectOf($actor->actorId())->flatMap($this->projects->findById(...));
    }
}
