<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Extensions\ExtensionFetchNotes;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Removes the container a stopped look runs in, found by its exact name.
 */
#[Tries(3), Backoff(5)]
#[Queue('long'), Connection('long')]
final class RemoveExtensionLookupContainer implements Job, ShouldQueue
{
    public function __construct(
        public readonly string $actorId,
        public readonly string $asked,
    ) {}

    public function handle(DockerService $docker): void
    {
        $name = ExtensionFetchNotes::containerNameOf($this->actorId, $this->asked);

        foreach ($docker->inspectNamed($name) as $container) {
            $docker->removeContainer($container->id);
        }
    }
}
