<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use Domain\Core\Agents\Contracts\DockerAccess;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * Lets an agent use a project's own Docker when its profile, offered or hidden, allows it.
 */
final readonly class ProfileDockerAccess implements DockerAccess
{
    public function __construct(private HoldingProfiles $profiles) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allowsDocker(string $actorId): bool
    {
        $profiles = $this->profiles->holding($actorId);

        return $profiles !== []
            && array_all($profiles, static fn (Profile $profile): bool => $profile->access->allowsDocker());
    }
}
