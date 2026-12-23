<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

/**
 * Gives a check that runs as an agent the secrets the agent can use.
 */
interface CheckSecrets
{
    /**
     * The tokens of secrets in the command, each once, with the id of its secret.
     *
     * @param  string  $command
     * @return array<string, string>
     */
    public function tokensIn(string $command): array;

    /**
     * The values of those of the secrets the agent can use, by their ids.
     *
     * @param  string  $agentId
     * @param  list<string>  $secretIds
     * @return array<string, string>
     */
    public function valuesFor(string $agentId, array $secretIds): array;
}
