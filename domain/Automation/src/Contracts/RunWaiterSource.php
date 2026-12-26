<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

/**
 * Provides the actors waiting for runs of an automation.
 */
interface RunWaiterSource
{
    /**
     * The actors waiting for any of the given runs.
     *
     * @param  list<string>  $runIds
     * @return list<string>
     */
    public function actorIdsFor(array $runIds): array;
}
