<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Artifacts\Commands\SweepArtifactLinks\SweepArtifactLinksCommand;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Ends expired links and abandoned reviews.
 */
#[RunEvery(1)]
#[Queue('long'), Connection('long')]
final class SweepArtifactLinks implements ShouldQueue
{
    use Queueable;

    /**
     * Ends a bounded number.
     */
    public function handle(CommandBus $commands): void
    {
        $commands->dispatch(new SweepArtifactLinksCommand());
    }
}
