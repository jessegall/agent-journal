<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Contracts\CommandEnd as CommandEndContract;
use Closure;
use App\Deprecated\Bus\CommandCall;

/**
 * Hands a command that passed every middleware to its handler.
 *
 * @deprecated
 */
final readonly class CommandEnd implements CommandEndContract
{
    public function finish(CommandCall $call, Closure $handler): mixed
    {
        return $handler($call->command());
    }
}
