<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;

/**
 * Says in which project an agent works, given by a part of the journal that keeps its own places to work, such as a
 * terminal.
 */
interface WorkingProjectSource
{
    /**
     * The id of the project the agent works in there now; none for one that works elsewhere.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function projectIdOf(string $actorId): Option;

    /**
     * The same for several agents, read together; one that works elsewhere is left out.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string> the project's id by the agent's actor id
     */
    public function projectIdsOf(array $actorIds): array;

    /**
     * Whether the agent works there now in the folder its project is linked to, and not in a copy of it.
     */
    public function isInLinkedFolder(string $actorId): bool;

    /**
     * The id of the project the run works or worked in there; none for one that worked elsewhere.
     *
     * @param  DriverRunContract  $run
     * @return Option<string>
     */
    public function projectIdOfRun(DriverRunContract $run): Option;
}
