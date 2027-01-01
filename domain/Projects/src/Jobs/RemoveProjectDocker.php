<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Projects\Data\DockerStoreFolderData;
use Domain\Projects\Support\ProjectDockerRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Stops the Docker of each deleted folder and removes its images, containers and databases.
 */
#[Tries(3), Backoff(5)]
#[Queue('long'), Connection('long')]
final readonly class RemoveProjectDocker implements Job, ShouldQueue
{
    /**
     * @param  list<DockerStoreFolderData>  $folders
     */
    public function __construct(public array $folders) {}

    /**
     * Removes the folders' Docker.
     */
    public function handle(ProjectDockerRunner $docker): void
    {
        $docker->remove($this->folders);
    }
}
