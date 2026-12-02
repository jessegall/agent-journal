<?php

declare(strict_types=1);

namespace App\Shell\Pipes\Supervision\Builtins;

use App\Bus\Contracts\Pipe;
use App\Processes\Enums\ExitStatus;
use App\Shell\Execution\BuiltinCall;
use App\Shell\Execution\BuiltinEnded;

/**
 * false: fails and changes nothing.
 */
final readonly class Fail implements Pipe
{
    public function handle(BuiltinCall $call): BuiltinEnded
    {
        return $call->ended(ExitStatus::Failure->status(), $call->context());
    }
}
