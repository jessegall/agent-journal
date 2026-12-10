<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Middleware;

use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\CommandOriginValidatorSupplier;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use Closure;

/**
 * Checks a guarded command inside its transaction, before authorization and effects.
 *
 * @deprecated
 */
final readonly class GuardCommandOrigin implements CommandMiddleware
{
    public function __construct(private CommandOriginValidatorSupplier $validations) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        if (! $this->validations->permits($call->original())) {
            return null;
        }

        return $next($call);
    }
}
