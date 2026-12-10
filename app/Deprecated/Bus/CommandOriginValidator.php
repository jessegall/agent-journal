<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\States\Engine\Enums\CommandOriginStatus;
use Closure;

/**
 * A precondition and its outcome for one submitted command instance.
 *
 * @deprecated
 */
final class CommandOriginValidator
{
    private CommandOriginStatus $status = CommandOriginStatus::Eligible;

    /**
     * @param  Command<mixed>  $command
     * @param  Closure(): CommandOriginStatus  $validation
     */
    public function __construct(private readonly Command $command, private readonly Closure $validation) {}

    /**
     * @param  Command<mixed>  $command
     */
    public function permits(Command $command): bool
    {
        if ($this->isDifferentCommand($command)) {
            return true;
        }

        $this->status = ($this->validation)();

        return $this->status === CommandOriginStatus::Eligible;
    }

    public function status(): CommandOriginStatus
    {
        return $this->status;
    }

    /**
     * @param  \App\Bus\Contracts\Command<*>  $command
     */
    private function isDifferentCommand(Command $command): bool
    {
        return $this->command !== $command;
    }
}
