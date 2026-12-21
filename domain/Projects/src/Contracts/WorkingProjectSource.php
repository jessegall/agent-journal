<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Options\Option;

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
}
