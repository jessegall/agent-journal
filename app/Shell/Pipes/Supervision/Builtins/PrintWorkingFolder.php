<?php

declare(strict_types=1);

namespace App\Shell\Pipes\Supervision\Builtins;

use App\Bus\Contracts\Pipe;
use App\Processes\Enums\ExitStatus;
use App\Shell\Execution\BuiltinCall;
use App\Shell\Execution\BuiltinEnded;

/**
 * pwd: prints the folder the run is in.
 */
final readonly class PrintWorkingFolder implements Pipe
{
    public function handle(BuiltinCall $call): BuiltinEnded
    {
        return $call->ended(ExitStatus::Success->status(), $call->context(), $call->context()->workingFolder."\n");
    }
}
