<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts;

use App\Deprecated\Bus\CommandCall;
use Closure;

/**
 * Where a command ends once it passed every middleware: the handler in production, the command recorder in a test.
 *
 * @deprecated
 */
interface CommandEnd
{
    /**
     * @param  Closure(Command<mixed>): mixed  $handler  Laravel's continuation, which calls the handler
     */
    public function finish(CommandCall $call, Closure $handler): mixed;
}
