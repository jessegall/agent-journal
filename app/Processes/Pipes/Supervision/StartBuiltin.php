<?php

declare(strict_types=1);

namespace App\Processes\Pipes\Supervision;

use App\Bus\Contracts\Pipe;
use App\Processes\Exceptions\SupervisorRefused;
use App\Processes\Execution\QueuedPart;
use App\Shell\Enums\BuiltinCommand;
use App\Shell\Execution\BuiltinCall;

/**
 * Starts a builtin inside the supervisor itself: recorded as started on this machine, with its name and arguments.
 */
final readonly class StartBuiltin implements Pipe
{
    public function handle(QueuedPart $queued): BuiltinCall
    {
        [$name, $arguments] = [
            $queued->argv()[0],
            array_slice($queued->argv(), 1),
        ];

        $command = BuiltinCommand::tryFrom($name)
            ?? throw SupervisorRefused::unsupportedBuiltin($name, 'it has no adapter');

        $queued->startInside(gethostname() ?: 'unknown');

        return new BuiltinCall($queued, $command, $arguments);
    }
}
