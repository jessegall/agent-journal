<?php

declare(strict_types=1);

namespace App\Processes\Pipes\Supervision;

use App\Bus\Contracts\Pipe;
use App\Processes\Enums\OutputStream;
use App\Processes\Execution\SpawnedPart;
use App\Processes\Execution\SpawnedProcess;
use App\Processes\Support\Execution\DrainedPart;
use App\Support\Execution\StepOutcome;

/**
 * Reads a started part's output while it runs: every byte is recorded, and its standard output is kept for a
 * substitution up to the limit a step keeps.
 */
final readonly class DrainPart implements Pipe
{
    public function handle(SpawnedPart $spawned): DrainedPart
    {
        $queued = $spawned->queued;
        $events = $queued->state->events;
        $stdout = '';
        $printed = '';

        $keep = function (OutputStream $stream, string $bytes) use ($queued, $events, &$stdout, &$printed): void {
            $events->output($queued->part, $stream, $bytes);
            $isKept = $stream === OutputStream::Stdout && strlen($stdout) < StepOutcome::KEPT_OUTPUT_BYTE_LIMIT;
            $stdout .= $isKept ? $bytes : '';
            $printed .= strlen($printed) < StepOutcome::KEPT_OUTPUT_BYTE_LIMIT ? $bytes : '';
        };

        $drained = $spawned->process->drain($keep, SpawnedProcess::DRAIN_SECONDS, $queued->state->stop);

        return new DrainedPart($spawned, $stdout, $printed, $drained);
    }
}
