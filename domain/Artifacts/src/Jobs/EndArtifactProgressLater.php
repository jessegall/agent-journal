<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Artifacts\Commands\EndArtifactProgress\EndArtifactProgressCommand;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Ends the mark a version set once it has held as long as it may.
 */
final class EndArtifactProgressLater implements Job, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $artifactId,
        public readonly int $version,
        public readonly CarbonImmutable $until,
    ) {
        $this->delay($until);
    }

    /**
     * Ends it, unless a later version set another, or a queue that does not wait ran it early.
     */
    public function handle(CommandBus $commands): void
    {
        if ($this->until->isFuture()) {
            return;
        }

        $commands->dispatch(new EndArtifactProgressCommand($this->artifactId, new Some($this->version)));
    }
}
