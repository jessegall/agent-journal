<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Projects\Contracts\DockerAccess;
use Domain\Projects\ProjectsDomain;
use Override;

/**
 * Lets an agent use a project's own Docker when its profile, offered or hidden, allows it.
 */
#[RequiresOptionalDomain(ProjectsDomain::class)]
final readonly class ProfileDockerAccess implements DockerAccess
{
    public function __construct(private AgentAccessReader $access) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allowsDocker(string $actorId): bool
    {
        return $this->access->accessOf($actorId)->allowsDocker();
    }
}
