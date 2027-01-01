<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Authorization\RecordAuthorizer;
use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use Domain\Demos\Exceptions\DemoRefused;
use Domain\Demos\Models\Demo;
use Domain\Projects\Contracts\DockerAccess;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\ProjectCheckoutFilters;

/**
 * Who may make a demo: one who manages the project, holds a ready folder of it to write in and may use its Docker.
 */
final readonly class DemoAccess
{
    public function __construct(
        private ProjectsApi $projects,
        private ActorUserReader $users,
        private Journal $journal,
        private RecordAuthorizer $authorizer,
    ) {}

    /**
     * Refuses the actor who may not make a demo of the project.
     *
     * @param  Actor  $actor
     * @param  string  $projectId
     *
     * @throws DemoRefused
     */
    public function assertMayMake(Actor $actor, string $projectId): void
    {
        $project = $this->projects->findById($projectId)
            ->filter(fn (ProjectContract $found): bool => $this->users->manages($actor, $found->actorId));

        throw_if($project->isEmpty(), DemoRefused::noProject());
        throw_unless($project->get()->isDockerAllowed, DemoRefused::dockerDisabled());
        throw_unless($this->holdsFolder($actor->actorId(), $projectId), DemoRefused::noFileAccess());
    }

    /**
     * Whether the actor may see the demo.
     */
    public function maySee(Actor $actor, Demo $demo): bool
    {
        return $this->authorizer->allows($actor, new Policy(Demo::class, Authorize::Read), $demo->id);
    }

    /**
     * Whether the actor has a ready folder of the project that it writes in, and a domain lets it use Docker.
     */
    private function holdsFolder(string $actorId, string $projectId): bool
    {
        $checkouts = $this->projects->findCheckouts(ProjectCheckoutFilters::forActor($actorId));

        $isWriting = $checkouts->contains(
            static fn ($checkout): bool => $checkout->projectId === $projectId
                && $checkout->status->is(ProjectCheckoutStatus::Ready)
                && ! $checkout->isReadOnly,
        );

        $accesses = $this->journal->extensions()->implementing(DockerAccess::class)->make();

        return $isWriting
            && array_any($accesses, static fn (DockerAccess $access): bool => $access->allowsDocker($actorId));
    }
}
