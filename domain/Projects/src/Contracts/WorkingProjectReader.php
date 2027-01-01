<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Projects;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the project an agent or a run works in now, and the checkout the agent has open.
 */
#[Scoped]
#[Bind(Projects\Support\WorkingProjectReader::class)]
interface WorkingProjectReader
{
    /**
     * The project of the agent's terminal, open run, or linked folder, falling back to its latest run's project
     * when no run is open and the latest run was a container turn whose copy is still ready.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function projectOf(string $actorId): Option;

    /**
     * The same projects as projectOf(), read together, omitting agents with no project.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string> the project's id by the agent's actor id
     */
    public function projectsOf(array $actorIds): array;

    /**
     * The id of the checkout the agent works in now; none while it works in none.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function checkoutOf(string $actorId): Option;

    /**
     * Whether the agent works in the folder on a user's machine its project is linked to, and not in a copy of it.
     */
    public function isInLinkedFolder(string $actorId): bool;

    /**
     * The id of the project the run works or worked in; none when that is not certain.
     *
     * @param  DriverRunContract  $run
     * @return Option<string>
     */
    public function projectOfRun(DriverRunContract $run): Option;
}
