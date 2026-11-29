<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerRunsCommand;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;

/**
 * A caller no handler reaches, such as a listener or a controller, dispatches as before.
 */
final readonly class OutsideCaller
{
    public function __construct(private CommandBus $commands) {}

    public function send(Command $child): mixed
    {
        return $this->commands->run($child);
    }
}
