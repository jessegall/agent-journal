<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

use App\Engine\Bus\PendingCommand;
use Closure;

/**
 * A step every command passes on its way to its handler, inside the command's transaction. It hands the pending
 * command on to $next, changed or as it is, and gives back what $next gave.
 */
interface CommandMiddleware
{
    /**
     * @param  Closure(PendingCommand): mixed  $next
     */
    public function handle(PendingCommand $pending, Closure $next): mixed;
}
