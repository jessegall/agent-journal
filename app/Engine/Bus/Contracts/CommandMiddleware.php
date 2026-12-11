<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

use App\Engine\Bus\CommandEnvelope;
use Closure;

/**
 * A step every command passes through on its way to its handler, inside the command's transaction. It passes the
 * command's envelope on to $next, changed or as it is, and returns what $next returned.
 */
interface CommandMiddleware
{
    /**
     * Does its part for the command, then passes the envelope on.
     *
     * @param  Closure(CommandEnvelope): mixed  $next
     * @return mixed
     */
    public function handle(CommandEnvelope $envelope, Closure $next): mixed;
}
