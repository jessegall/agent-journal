<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Pipes;

use App\Accounts\Routines\AgentUserProbeRoutine;
use App\Accounts\Routines\Data\RunningProbe;
use App\Bus\Routines\Routine;
use Generator;

final readonly class WaitForProbe
{
    public function __construct(private AgentUserProbeRoutine $routine) {}

    /**
     * @return Generator<int, mixed, mixed, RunningProbe>
     */
    public function handle(RunningProbe $running): Generator
    {
        $wait = Routine::await(fn (): bool => $this->routine->hasExited($running), 'probe-ended', $running->probe);

        yield Routine::timeoutAt($running->deadline(), $wait);

        return $running;
    }
}
