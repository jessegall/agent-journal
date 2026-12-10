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
    public function dispatch(Command $command): mixed;
}
