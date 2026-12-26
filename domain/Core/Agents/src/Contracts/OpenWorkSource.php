<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

/**
 * A domain that gives agents work of its own, such as tasks. A child agent that still has some is not done, also while
 * it rests.
 */
interface OpenWorkSource
{
    /**
     * Which of the actors have work there that is not done yet, by their ids.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function actorIdsWithOpenWork(array $actorIds): array;
}
