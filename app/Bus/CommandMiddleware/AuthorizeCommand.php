<?php

declare(strict_types=1);

namespace App\Bus\CommandMiddleware;

use App\Bus\CommandCall;
use App\Bus\CommandTargets;
use App\Bus\Contracts\CommandMiddleware;
use Closure;

/**
 * The first step inside a command's transaction: a declared command's target is resolved, locked and authorized for
 * the acting actor before any receipt lookup or effect; a refusal leaves only its refusal receipt.
 */
final readonly class AuthorizeCommand implements CommandMiddleware
{
    public function __construct(private CommandTargets $targets) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        return $next($this->targets->authorized($call));
    }
}
