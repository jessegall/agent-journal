<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\MiddlewareRegistration\CommandMiddleware;

use App\Bus\CommandCall;
use App\Bus\Contracts\CommandMiddleware;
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
