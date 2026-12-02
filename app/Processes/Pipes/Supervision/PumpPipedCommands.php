<?php

declare(strict_types=1);

namespace App\Processes\Pipes\Supervision;

use App\Bus\Contracts\Pipe;
use App\Processes\Enums\OutputStream;
use App\Processes\Execution\SpawnedPart;
use App\Processes\Support\Execution\PipelinePump;
use App\Support\Execution\PipedCommands;
use App\Support\Execution\StepOutcome;

/**
 * Pumps each command's output into the next while they run, recording every byte, and keeps the last command's
 * standard output up to the limit a step keeps.
 */
final readonly class PumpPipedCommands implements Pipe
{
    public function handle(PipedCommands $commands): PipedCommands
    {
        $started = $commands->started;
        $stdout = '';
        $printed = '';

        $pump = function (int $index, OutputStream $stream, string $bytes) use ($started, &$stdout, &$printed): void {
            $started[$index]->recordOutput($stream, $bytes);
            $isLast = $index === array_key_last($started);

            $kept = $isLast
                && $stream === OutputStream::Stdout
                && strlen($stdout) < StepOutcome::KEPT_OUTPUT_BYTE_LIMIT;

            $stdout .= $kept ? $bytes : '';

            // Only the last command's standard output reaches the screen; every command's errors do.
            $shown = ($isLast || $stream === OutputStream::Stderr)
                && strlen($printed) < StepOutcome::KEPT_OUTPUT_BYTE_LIMIT;

            $printed .= $shown ? $bytes : '';
        };

        $processes = array_map(fn (SpawnedPart $part) => $part->process, $started);
        new PipelinePump()->run($processes, $pump, $commands->stopSignal());

        return $commands->withOutput($stdout, $printed);
    }
}
