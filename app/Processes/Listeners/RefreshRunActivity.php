<?php

declare(strict_types=1);

namespace App\Processes\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\Listener;
use App\Processes\Commands\CountRunUpdate\CountRunUpdateCommand;
use App\Processes\Events\SegmentRunCaptured;
use App\Processes\RunUpdateThrottle;

/**
 * A committed chunk changes its segment's activity view: the pages that show the run get a live update, at most one a
 * second.
 *
 * @deprecated
 */
#[InCommandTransaction]
final readonly class RefreshRunActivity implements Listener
{
    public function __construct(private CommandBus $commands, private RunUpdateThrottle $updateThrottle) {}

    public function handle(SegmentRunCaptured $captured): void
    {
        if (! $this->updateThrottle->isDue($captured->runId)) {
            return;
        }

        $this->commands->run(new CountRunUpdateCommand($captured->runId, $captured->segmentId));
    }
}
