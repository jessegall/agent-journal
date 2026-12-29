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
    public function managedAmong(Actor $actor, array $keys): array
    {
        $projects = $this->api->findManyById($keys);

        if (! $this->permissions->coversAll($actor)) {
            $owners = $projects->map(static fn (ProjectContract $project): string => $project->actorId)->unique();
            $managed = $owners->filter(fn (string $owner): bool => $this->users->manages($actor, $owner))->all();

            $projects = $projects->filter(
                static fn (ProjectContract $project): bool => in_array($project->actorId, $managed, true),
            );
        }

        return array_values(array_map(strval(...), $projects->keys()->all()));
    }
}
