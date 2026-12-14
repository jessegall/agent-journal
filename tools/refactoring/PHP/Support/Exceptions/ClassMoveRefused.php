<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Exceptions;

use RuntimeException;

/**
 * A class move the shared tree cannot make: the class is not in the codebase, or the project has no place for its new
 * name.
 */
final class ClassMoveRefused extends RuntimeException
{
    /**
     * @param  string  $class
     * @return self
     */
    public static function notInCodebase(string $class): self
    {
        return new self("{$class} is not declared in the codebase, so it cannot move.");
    }

    /**
     * @param  list<string>  $words
     * @return self
     */
    public static function unpaired(array $words): self
    {
        $given = implode(' ', $words);

        return new self("Name each class with its new name, in pairs: {$given}");
    }

    /**
     * @param  string  $class
     * @return self
     */
    public static function noLocation(string $class): self
    {
        return new self("No PSR-4 prefix of the project holds {$class}, so it has no file to move to.");
    }
}
