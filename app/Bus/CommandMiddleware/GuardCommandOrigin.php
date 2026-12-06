<?php

declare(strict_types=1);

namespace App\Bus\CommandMiddleware;

use App\Bus\CommandCall;
use App\Bus\CommandOriginCheckSupplier;
use App\Bus\Contracts\CommandMiddleware;
use Closure;

/**
 * Checks a guarded command inside its transaction, before authorization and effects.
 */
final readonly class GuardCommandOrigin implements CommandMiddleware
{
    public function __construct(private CommandOriginCheckSupplier $checks) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        if (! $this->checks->permits($call->original())) {
            return null;
        }

        return $next($call);
    }
}
