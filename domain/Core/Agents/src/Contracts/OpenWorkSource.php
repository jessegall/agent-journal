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

    /**
     * Which of the actors have work there that waits for something the journal opens it on, by their ids.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function actorIdsWithAwaitedWork(array $actorIds): array;
}
