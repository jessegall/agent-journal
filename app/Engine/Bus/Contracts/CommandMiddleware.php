<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

use App\Engine\Bus\CommandEnvelope;
use Closure;

/**
 * A step every command passes on its way to its handler, inside the command's transaction. It hands the command's
 * envelope on to $next, changed or as it is, and gives back what $next gave.
 */
interface CommandMiddleware
{
    /**
     * Does its part for the command, then passes the envelope on.
     *
     * @param  Closure(CommandEnvelope): mixed  $next
     */
    public function handle(CommandEnvelope $envelope, Closure $next): mixed;
}
