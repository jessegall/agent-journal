<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Data\OpenProjectBundleData;
use Domain\Projects\Exceptions\ProjectRefused;

/**
 * Restricts a branch transfer to a project's user and agents acting for that user.
 */
final readonly class BundleAccess
{
    public function __construct(private ActorUserReader $users, private DriverRunStore $runs) {}

    /**
     * Requires ownership of the files, even when the actor can view the project.
     */
    public function requireOwner(ProjectContract $project, Actor $requester, OpenProjectBundleData $data): void
    {
        $owner = $this->users->userIdOf($project->actorId);

        if ($owner !== $this->users->userIdOf($requester->actorId())) {
            throw ProjectRefused::bundleOwner();
        }

        foreach ([$data->sourceRunId, $data->readerRunId] as $runId) {
            $run = $this->runs->findById($runId)->getOrThrow(ProjectRefused::bundleOwner());

            if ($owner !== $this->users->userIdOf($run->actorId) || ! $run->isActive()) {
                throw ProjectRefused::bundleOwner();
            }
        }
    }
}
