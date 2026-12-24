<?php

declare(strict_types=1);

namespace Domain\Automation\Exceptions;

use App\Engine\Bus\Command;
use LogicException;

/**
 * A tool made for commands on an automation made another command.
 */
final class CommandMismatch extends LogicException
{
    /**
     * The command that changes no automation.
     */
    public static function of(Command $command): self
    {
        return new self($command::class.' changes no automation.');
    }
}
