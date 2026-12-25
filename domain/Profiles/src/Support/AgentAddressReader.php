<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

/**
 * Reads the addresses an agent may reach: those every profile that holds it has open.
 */
final readonly class AgentAddressReader
{
    public function __construct(private AgentAccessReader $access) {}

    /**
     * The addresses, each with its port; none for an agent on no profile.
     *
     * @param  string  $agentId
     * @return list<string>
     */
    public function addressesOf(string $agentId): array
    {
        return $this->access->accessOf($agentId)->addresses();
    }
}
