<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Middleware;

use App\Engine\Bus\CommandCall;
use App\Engine\Bus\Contracts\CommandMiddleware;
use Closure;

/**
 * Misbehaves: runs the command twice.
 */
final readonly class CallsNextTwice implements CommandMiddleware
{
    public function handle(CommandCall $call, Closure $next): mixed
    {
        $next($call);

        return $next($call);
    }
}
