<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Artifacts\Support\ReleaseDisk;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Removes the kept public files of an artifact that is gone; those that stay are removed by the daily sweep.
 */
#[Tries(3), Backoff(5)]
#[Queue('long'), Connection('long')]
final readonly class RemoveKeptArtifactFiles implements BusMessage, ShouldQueue
{
    public function __construct(public string $artifactId) {}

    /**
     * Removes the files.
     */
    public function handle(ReleaseDisk $disk): void
    {
        $disk->removeKept($this->artifactId);
    }
}
