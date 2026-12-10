<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Middleware;

use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use Closure;

final readonly class WriteRecord implements CommandMiddleware
{
    /** @param Closure(CommandCall): void $write */
    public function __construct(private Closure $write) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        ($this->write)($call);

        return $next($call);
    }
}
