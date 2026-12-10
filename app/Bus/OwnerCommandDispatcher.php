<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\OwnerCommandDispatcher as OwnerCommandsContract;
use PhpOption\Option;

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
