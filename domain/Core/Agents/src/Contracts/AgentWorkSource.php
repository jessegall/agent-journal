<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use Domain\Core\Agents\Dto\OpenWork;

/**
 * A domain that gives agents work, so an agent that drops out in the middle of it is started again.
 */
interface AgentWorkSource
{
    /**
     * The work of the actors that is not finished, read for all of them at once.
     *
     * @param  list<string>  $actorIds
     * @return list<OpenWork>
     */
    public function openWorkOf(array $actorIds): array;

    /**
     * Gives the work to somebody else after the last try; false when nobody takes it over by itself.
     */
    public function takeOver(OpenWork $work): bool;
}
