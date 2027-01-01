<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Projects\Support\ProjectDockerRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Stops the daemons of every folder of a project whose Docker was turned off; their data stays.
 */
#[Tries(3), Backoff(5)]
#[Queue('long'), Connection('long')]
final readonly class StopProjectDocker implements Job, ShouldQueue
{
    public function __construct(public string $projectId) {}

    /**
     * Stops the project's daemons.
     */
    public function handle(ProjectDockerRunner $docker): void
    {
        $docker->stopProject($this->projectId);
    }
}
