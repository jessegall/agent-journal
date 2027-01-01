<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Domains\Attributes\RunEvery;
use Carbon\CarbonImmutable;
use Domain\Artifacts\Support\ArtifactDisk;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Removes the files held for more than an hour, which a broken program left behind.
 */
#[RunEvery(1440)]
#[Queue('long'), Connection('long')]
final class SweepHeldArtifactFiles implements ShouldQueue
{
    use Queueable;

    /**
     * Looks at every held file.
     */
    public function handle(ArtifactDisk $disk): void
    {
        $disk->removeHeldSince(CarbonImmutable::now()->subHour());
    }
}
