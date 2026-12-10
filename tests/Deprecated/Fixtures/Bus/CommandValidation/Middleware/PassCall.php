<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Middleware;

use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use Closure;

final class PassCall implements CommandMiddleware
{
    public function handle(CommandCall $call, Closure $next): mixed
    {
        return $next($call);
    }
}
