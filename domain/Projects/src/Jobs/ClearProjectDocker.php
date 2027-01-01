<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Projects\Support\ProjectDockerCleaner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Clears the Docker of the next project that is due, so many projects are never looked at at the same moment.
 */
#[RunEvery(5)]
#[Queue('long'), Connection('long')]
final class ClearProjectDocker implements BusMessage, ShouldQueue
{
    /**
     * Clears one project's Docker.
     */
    public function handle(ProjectDockerCleaner $cleaner): void
    {
        $cleaner->clearNext();
    }
}
