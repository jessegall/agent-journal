<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

use App\Engine\Bus\Command;
use App\Engine\States\Contracts\CommandRequestReceiver;

/**
 * The commands that a state of the domain can refuse; any other command runs without a walk of the stack.
 */
interface RefusableCommandSource
{
    /**
     * Whether a state of the domain can refuse this call of the command.
     */
    public function isRefusable(Command $command): bool;

    /**
     * The state that refuses those commands.
     *
     * @return class-string<CommandRequestReceiver>
     */
    public function refusingState(): string;
}
