<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

use App\Engine\Bus\Command;

/**
 * A state that may say no to a command of its actor before the command runs.
 */
interface CommandRequestReceiver
{
    /**
     * The name of the method a walk of the stack calls for a requested command.
     */
    public const string METHOD = 'onCommandRequested';

    /**
     * What the receiver yields for the command its actor is about to run: a refusal stops it.
     *
     * @param  Command  $command
     * @return iterable<mixed>
     */
    public function onCommandRequested(Command $command): iterable;
}
