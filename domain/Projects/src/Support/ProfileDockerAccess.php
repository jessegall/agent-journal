<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\Contracts\DockerAccess;
use Override;

/**
 * Lets an agent use a project's own Docker when its profile allows it.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class ProfileDockerAccess implements DockerAccess
{
    public function __construct(private ProfilesApi $profiles) {}

    #[Override]
    public function allowsDocker(string $actorId): bool
    {
        return $this->profiles->allowsDocker($actorId);
    }
}
