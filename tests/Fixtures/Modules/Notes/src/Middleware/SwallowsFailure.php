<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Middleware;

use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use Closure;
use Throwable;

/**
 * Misbehaves: catches a failure below it and goes on.
 */
final readonly class SwallowsFailure implements CommandMiddleware
{
    public function handle(CommandCall $call, Closure $next): mixed
    {
        try {
            return $next($call);
        } catch (Throwable) {
            return null;
        }
    }
}
