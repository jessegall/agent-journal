<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerRunsCommand;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;

/**
 * The bound implementation of the work contract, which would run the command itself.
 */
final readonly class FixtureMessageWork implements FixtureWork
{
    public function __construct(private CommandBus $commands) {}

    public function assign(Command $child): mixed
    {
        return $this->commands->run($child);
    }
}
