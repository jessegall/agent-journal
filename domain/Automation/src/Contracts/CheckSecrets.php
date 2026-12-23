<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

/**
 * Gives a check that runs as an agent the secrets the agent can use.
 */
interface CheckSecrets
{
    /**
     * The values of those of the secrets the agent can use, by their ids.
     *
     * @param  string  $agentId
     * @param  list<string>  $secretIds
     * @return array<string, string>
     */
    public function valuesFor(string $agentId, array $secretIds): array;
}
