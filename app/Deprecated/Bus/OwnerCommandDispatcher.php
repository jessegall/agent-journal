<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\OwnerCommandDispatcher as OwnerCommandsContract;
use PhpOption\Option;
use App\Deprecated\Bus\ConsoleOwner;

/**
 * Runs a console command's bus command as the configured owner, and ends the owner's turn when it is done.
 *
 * @deprecated
 */
final readonly class OwnerCommandDispatcher implements OwnerCommandsContract
{
    public function __construct(
        private ConsoleOwner $owner,
        private CommandBus $commands,
    ) {}

    public function run(Command $command): Option
    {
        return $this->owner->within(fn () => $this->commands->run($command));
    }
}
