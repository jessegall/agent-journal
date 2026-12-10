<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\MiddlewareRegistration\Middleware;

use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use Closure;

/**
 * A command middleware that passes every call on unchanged.
 */
final class PassingMiddleware implements CommandMiddleware
{
    public function handle(CommandCall $call, Closure $next): mixed
    {
        return $next($call);
    }
}
