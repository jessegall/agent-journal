<?php

declare(strict_types=1);

namespace App\Shell\Pipes\Supervision\Builtins;

use App\Bus\Contracts\Pipe;
use App\Processes\Enums\ExitStatus;
use App\Shell\Execution\BuiltinCall;
use App\Shell\Execution\BuiltinEnded;

/**
 * true and the colon: succeed and change nothing.
 */
final readonly class Succeed implements Pipe
{
    public function handle(BuiltinCall $call): BuiltinEnded
    {
        return $call->ended(ExitStatus::Success->status(), $call->context());
    }
}
