<?php

declare(strict_types=1);

namespace App\Processes\Pipes\Supervision;

use App\Bus\Contracts\Pipe;
use App\CommandRules\Execution\BuiltinEnded;
use App\Processes\Data\PartEnd;
use App\Processes\Enums\OutputStream;
use App\Support\Execution\StepOutcome;

/**
 * Records what a builtin printed and how it ended, and gives its step the builtin's status, context and output.
 */
final readonly class EndBuiltin implements Pipe
{
    public function handle(BuiltinEnded $ended): StepOutcome
    {
        $queued = $ended->call->queued;
        $events = $queued->state->events;

        $printed = [
            OutputStream::Stdout->value => $ended->stdout,
            OutputStream::Stderr->value => $ended->stderr,
        ];

        // A stream holding just "0" is output too; a plain filter would take it for nothing.
        foreach (array_filter($printed, fn (string $bytes) => $bytes !== '') as $stream => $bytes) {
            $events->output($queued->part, OutputStream::from($stream), $bytes);
        }

        $events->ended($queued->part, PartEnd::exited($ended->status->code), true);

        return new StepOutcome($ended->status, $ended->context, $ended->stdout, $ended->stdout.$ended->stderr);
    }
}
