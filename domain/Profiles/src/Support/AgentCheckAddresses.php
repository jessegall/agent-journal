<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\CheckAddresses;
use Override;

/**
 * Opens for a check that runs as an agent what the profile of the agent may reach.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class AgentCheckAddresses implements CheckAddresses
{
    public function __construct(private AgentAddressReader $addresses) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addressesFor(string $agentId): array
    {
        return $this->addresses->addressesOf($agentId);
    }
}
