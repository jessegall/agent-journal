<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Exceptions;

use InvalidArgumentException;

/**
 * A refactor tool was asked for by a name no tool has.
 */
final class RefactorToolUnknown extends InvalidArgumentException
{
    /**
     * @param  string  $name
     * @param  list<string>  $known
     * @return self
     */
    public static function named(string $name, array $known): self
    {
        $list = implode(', ', $known);

        return new self("No refactor tool is named {$name}. The tools are: {$list}.");
    }
}
