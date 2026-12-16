<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Projects\Support\ProjectDockerRunner;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Stops the daemons of every folder of a project whose Docker was turned off; their data stays.
 */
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
