<?php

declare(strict_types=1);

namespace Tests\Fixtures\MessageLineJobs;

use App\Engine\Docker\Contracts\DockerService;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Takes its line from a trait.
 */
final class ListShelves implements ShouldQueue
{
    use ReadsShelves;

    public function handle(DockerService $docker): void {}
}
