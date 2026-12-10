<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\CommandEnd as CommandEndContract;
use Closure;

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
