<?php

declare(strict_types=1);

namespace Domain\Notes\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Notes\Exceptions\NoteRefused;
use Domain\Projects\Contracts\ProjectFinder;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Projects\Contracts\WorkingProjectReader;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the project a note is kept with.
 */
#[Scoped]
final readonly class NoteProjectFinder
{
    public function __construct(private ProjectFinder $finder, private WorkingProjectReader $workingProjects) {}

    /**
     * The id of the project of the name, or of the one that holds its folder; refused when there is none.
     */
    public function named(string $name): string
    {
        return $this->finder->idNamed($name)->getOrThrow(NoteRefused::projectGone());
    }

    /**
     * The id of the project of the name; none for the choice of no project.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public function chosen(string $name): Option
    {
        if ($name === ProjectRecords::NO_PROJECT) {
            return new None();
        }

        return new Some($this->named($name));
    }

    /**
     * The id of the project the actor works in; refused while it works in none.
     */
    public function ofWork(Actor $actor): string
    {
        return $this->workingProjects->projectOf($actor->actorId())->getOrThrow(NoteRefused::withoutProject());
    }
}
