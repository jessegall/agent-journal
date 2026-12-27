<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

/**
 * A command a script may run with DISPATCH, as the actor the script runs for.
 */
interface DispatchableCommand
{
    /**
     * Does what the command is for with the values, through the domain it is about.
     */
    public function run(object $values): void;
}
