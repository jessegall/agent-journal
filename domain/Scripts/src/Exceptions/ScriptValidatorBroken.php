<?php

declare(strict_types=1);

namespace Domain\Scripts\Exceptions;

use LogicException;

/**
 * The validator lost track of a script it validates, which its own code would have to cause.
 */
final class ScriptValidatorBroken extends LogicException
{
    /**
     * Fails when no block's types of actor are held while a block is validated.
     */
    public static function withoutActorTypes(): self
    {
        return new self('The script validator holds no types of actor for the block it validates.');
    }

    /**
     * A run of a revision that holds no compiled script, which every revision that runs has.
     */
    public static function withoutCompiled(): self
    {
        return new self('A script ran from a revision without its compiled script.');
    }

    /**
     * Fails when a saved script runs with a full name the validator let through but nothing stands for.
     */
    public static function withoutName(): self
    {
        return new self('A saved script names a value the journal does not have; it was not validated.');
    }
}
