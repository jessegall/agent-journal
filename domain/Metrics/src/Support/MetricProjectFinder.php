<?php

declare(strict_types=1);

namespace Domain\Metrics\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Metrics\Exceptions\MetricRefused;
use Domain\Projects\Contracts\ProjectFinder;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Projects\Contracts\WorkingProjectReader;

/**
 * Finds the project a metric's name belongs to.
 */
final readonly class MetricProjectFinder
{
    public function __construct(private ProjectFinder $finder, private WorkingProjectReader $workingProjects) {}

    /**
     * The project named, or else the one the actor works in; none for "none" and for an actor that works in none.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $named
     * @return Option<string>
     */
    public function projectFor(Actor $actor, Option $named = new None()): Option
    {
        foreach ($named as $name) {
            return $this->chosen($name);
        }

        return $this->workingProjects->projectOf($actor->actorId());
    }

    /**
     * The project of the name; none for the choice of no project.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public function chosen(string $name): Option
    {
        if ($name === ProjectRecords::NO_PROJECT) {
            return new None();
        }

        return new Some($this->finder->idNamed($name)->getOrThrow(
            MetricRefused::because('unknown_project', ['project' => $name]),
        ));
    }
}
