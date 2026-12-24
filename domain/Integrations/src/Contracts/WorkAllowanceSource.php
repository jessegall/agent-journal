<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use Domain\Integrations\Dto\WorkAllowance;

/**
 * Says what the owners of integrations allowed for the work an agent does now, such as that of one automation.
 */
interface WorkAllowanceSource
{
    /**
     * What is allowed for the running turn of the agent.
     *
     * @param  string  $actorId
     * @return list<WorkAllowance>
     */
    public function allowancesFor(string $actorId): array;
}
