<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Drivers\Contracts\ContainerExtension;
use App\Engine\Drivers\DriverProcessOptions;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * Writes on an agent's container which addresses its profile may reach, so they open for that container alone. Other
 * addresses on the profile make another container of it, from the agent's next turn on.
 */
final readonly class ProfileAddressExtension implements ContainerExtension
{
    public function __construct(private HoldingProfiles $profiles) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function extend(ContainerStart $container, DriverProcessOptions $start): ContainerStart
    {
        $addresses = $this->addressesOf($start->actorId);

        if ($addresses === []) {
            return $container;
        }

        return $container->withAnnotation(ContainerStart::OPEN_ADDRESSES_ANNOTATION, implode(' ', $addresses));
    }

    /**
     * The addresses every profile that holds the agent may reach; none for an agent on no profile.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function addressesOf(string $actorId): array
    {
        $lists = array_map(
            static fn (Profile $profile): array => $profile->access->addressLabels(),
            $this->profiles->holding($actorId),
        );

        if ($lists === []) {
            return [];
        }

        return array_values(array_unique(array_intersect(...$lists)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prepareTurn(DriverProcessOptions $start, string $containerId): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function beforeRemoval(string $containerId): void {}
}
