<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Middleware;

use App\Bus\CommandCall;
use App\Bus\Contracts\CommandMiddleware;
use Closure;

final readonly class WriteRecords implements CommandMiddleware
{
    /** @param Closure(CommandCall): void $write */
    public function __construct(private Closure $write) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        ($this->write)($call);

        return $next($call);
    }
}
