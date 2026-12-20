<?php

declare(strict_types=1);

namespace Domain\Scripts\Exceptions;

use LogicException;

/**
 * A domain registered a condition that is neither a comparison nor a predicate.
 */
final class ScriptConditionUnknown extends LogicException
{
    /**
     * Fails on a condition of the class.
     *
     * @param  class-string  $class
     * @return self
     */
    public static function ofClass(string $class): self
    {
        return new self("A script condition is a comparison or a predicate: {$class}");
    }
}
