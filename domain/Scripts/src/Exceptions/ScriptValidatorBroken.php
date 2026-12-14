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
}
