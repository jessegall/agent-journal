<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

/**
 * A command a script may run with DISPATCH, as the actor the script runs for.
 */
interface ScriptCommand extends DomainWord
{
    /**
     * The class of the values a script gives it; its properties give their names and types.
     *
     * @return class-string
     */
    public function values(): string;

    /**
     * Does what the command is for with the values, through the domain it is about.
     */
    public function run(object $values): void;
}
