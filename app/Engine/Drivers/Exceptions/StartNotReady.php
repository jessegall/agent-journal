<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Refuses the start of an agent while something it needs is still being made, such as its folder or its image; the start
 * works once that is ready.
 */
abstract class StartNotReady extends DomainRefusal
{
    /**
     * How long it can take until the start works, in seconds.
     */
    abstract public function secondsUntilReady(): int;
}
