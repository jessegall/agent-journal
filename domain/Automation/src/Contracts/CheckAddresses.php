<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

/**
 * Says what a check that runs as an agent may reach besides the web.
 */
interface CheckAddresses
{
    /**
     * The addresses that are open for the agent, each with its port, such as 203.0.113.7:22.
     *
     * @param  string  $agentId
     * @return list<string>
     */
    public function addressesFor(string $agentId): array;
}
