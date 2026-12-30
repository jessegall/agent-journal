<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Extensions\ExtensionFetchNotes;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Removes the container a stopped look runs in, found by its exact name.
 */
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
