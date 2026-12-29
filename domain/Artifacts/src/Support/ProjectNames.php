<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserPermissions;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Artifacts\Contracts\ArtifactProjectSource;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectFinder;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectsDomain;
use Override;

/**
 * The names of the journal's projects, and who manages one.
 */
#[RequiresOptionalDomain(ProjectsDomain::class)]
final readonly class ProjectNames implements ArtifactProjectSource
{
    public function __construct(
        private ProjectFinder $projects,
        private ProjectsApi $api,
        private ActorUserReader $users,
        private UserPermissions $permissions,
    ) {}

    #[Override]
    public function names(): array
    {
        return array_column($this->projects->choices(), 'label', 'value');
    }

    #[Override]
    public function isManagedBy(Actor $actor, string $key): bool
    {
        return $this->api->findById($key)
            ->filter(fn (ProjectContract $project): bool => $this->permissions->coversAll($actor)
                || $this->users->manages($actor, $project->actorId))
            ->isDefined();
    }
}
