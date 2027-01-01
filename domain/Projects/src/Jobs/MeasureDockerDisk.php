<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Support\KeptDockerDisk;
use Domain\Projects\Support\ProjectDockerRunner;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Measures the disk the projects keep their Docker on, outside every request.
 */
#[Queue('long'), Connection('long')]
final class MeasureDockerDisk implements BusMessage, ShouldBeUnique, ShouldQueue
{
    public int $tries = 1;

    /**
     * How long, in seconds, the job of a killed worker holds back the next one.
     */
    public int $uniqueFor = 120;

    /**
     * Keeps the space of the disk, or that it could not be read.
     */
    public function handle(ProjectDockerRunner $docker, KeptDockerDisk $kept): void
    {
        $kept->keep($docker->diskSpace(...));
    }
}
