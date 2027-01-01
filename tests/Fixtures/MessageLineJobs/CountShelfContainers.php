<?php

declare(strict_types=1);

namespace Tests\Fixtures\MessageLineJobs;

use App\Engine\Docker\Contracts\DockerService;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Asks Docker on the line that delivers messages.
 */
final class CountShelfContainers implements ShouldQueue
{
    public function handle(DockerService $docker): void {}
}
