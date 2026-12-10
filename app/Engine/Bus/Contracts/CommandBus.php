<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

use App\Engine\Bus\Command;

/**
 * Sends a command to its handler and gives back what the handler gave: a model as its resource, anything else as it
 * is. A domain class writes only through it.
 */
interface CommandBus
{
    /**
     * Runs the command and gives back what its handler returns.
     */
    public function dispatch(Command $command): mixed;

    /**
     * Sends a command once the running command has committed, or at once when none runs: for engine machinery that
     * hears something inside a command, such as a model being made.
     */
    public function dispatchAfterCommit(Command $command): void;
}
