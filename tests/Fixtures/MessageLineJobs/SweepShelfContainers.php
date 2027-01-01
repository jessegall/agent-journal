<?php

declare(strict_types=1);

namespace Tests\Fixtures\MessageLineJobs;

use App\Engine\Docker\Contracts\DockerService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;

/**
 * Asks Docker on the line for long work.
 */
#[Connection('long')]
final class SweepShelfContainers implements ShouldQueue
{
    public function handle(DockerService $docker): void {}
}
