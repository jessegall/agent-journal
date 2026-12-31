<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

use App\Engine\Bus\Command;

/**
 * The commands that a state of the domain can refuse; any other command runs without a walk of the stack.
 */
interface RefusableCommandSource
{
    /**
     * Whether a state of the domain can refuse this call of the command.
     */
    public function isRefusable(Command $command): bool;
}
