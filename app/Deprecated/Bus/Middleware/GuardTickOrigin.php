<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Middleware;

use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use App\Deprecated\States\Engine\TickOriginLock;
use Closure;

/**
 * Inside the command's transaction and before its handler, a command a tick produced takes the locks of its origin and
 * of the subjects it declared, in order, and checks their work is still live; the locks are held until it commits, and
 * a retried attempt checks again first.
 *
 * @deprecated
 */
final readonly class GuardTickOrigin implements CommandMiddleware
{
    public function __construct(private TickOriginLock $origins) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        $this->origins->lockFor($call->command());

        return $next($call);
    }
}
