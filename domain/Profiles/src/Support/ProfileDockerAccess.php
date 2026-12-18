<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Projects\Contracts\DockerAccess;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * Lets an agent use a project's own Docker when its profile lets it write anywhere and run commands.
 */
final readonly class ProfileDockerAccess implements DockerAccess
{
    #[Override]
    public function allowsDocker(string $actorId): bool
    {
        return Profile::query()->forAgent($actorId)->option()
            ->filter(static fn (Profile $profile): bool => $profile->access->allowsDocker())
            ->isDefined();
    }
}
