<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Listeners;

use App\Deprecated\Bus\Attributes\Listeners\InCommandTransaction;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Processes\Commands\CountRunUpdate\CountRunUpdateCommand;
use App\Deprecated\Processes\Events\SegmentRunCaptured;
use App\Deprecated\Processes\RunUpdateThrottle;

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
