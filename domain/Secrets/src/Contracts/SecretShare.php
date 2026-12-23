<?php

declare(strict_types=1);

namespace Domain\Secrets\Contracts;

/**
 * A way to share a secret with an agent without a message to it, such as through its profile.
 */
interface SecretShare
{
    /**
     * The ids of the secrets shared with the agent.
     *
     * @param  string  $agentId
     * @return list<string>
     */
    public function secretIdsFor(string $agentId): array;
}
