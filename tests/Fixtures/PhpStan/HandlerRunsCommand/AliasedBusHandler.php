<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerRunsCommand;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommandHandler;

final readonly class AliasedBusHandler implements CommandHandler
{
    public function __construct(private CommandBus $commands) {}

    public function handle(Command $child): mixed
    {
        $bus = $this->commands;

        return $bus->run($child);
    }
}
