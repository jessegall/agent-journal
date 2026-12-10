<?php

declare(strict_types=1);

namespace App\Bus\Middleware;

use App\Bus\CommandCall;
use App\Bus\Contracts\CommandMiddleware;
use App\Bus\Exceptions\ReadOnlyWriteRefused;
use App\Support\Reads\ReadOnlyRange;
use Closure;

/**
 * Refuses every command run while something only reads, a skill condition or a read tool, before anything is written.
 *
 * @deprecated
 */
final readonly class RefuseWriteDuringRead implements CommandMiddleware
{
    public function __construct(
        private ReadOnlyRange $range,
    ) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        foreach ($this->range->reader() as $reader) {
            throw ReadOnlyWriteRefused::for($call->command::class, $reader);
        }

        return $next($call);
    }
}
