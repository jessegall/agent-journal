<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\CommandEnd as CommandEndContract;
use Closure;

/**
 * Hands a command that passed every middleware to its handler, with the targets it was authorized on.
 */
final readonly class CommandEnd implements CommandEndContract
{
    public function __construct(private CommandTargetAuthorizer $targets) {}

    public function finish(CommandCall $call, Closure $handler): mixed
    {
        return $this->targets->authorize($call, $handler);
    }
}
