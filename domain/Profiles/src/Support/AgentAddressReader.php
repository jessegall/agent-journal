<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use Domain\Profiles\Models\Profile;

/**
 * Reads the addresses an agent may reach: those every profile that holds it has open.
 */
final readonly class AgentAddressReader
{
    public function __construct(private HoldingProfiles $profiles) {}

    /**
     * The addresses, each with its port; none for an agent on no profile.
     *
     * @param  string  $agentId
     * @return list<string>
     */
    public function addressesOf(string $agentId): array
    {
        $lists = array_map(
            static fn (Profile $profile): array => $profile->access->addressLabels(),
            $this->profiles->holding($agentId),
        );

        if ($lists === []) {
            return [];
        }

        return array_values(array_unique(array_intersect(...$lists)));
    }
}
