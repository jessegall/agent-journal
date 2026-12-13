<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Exceptions;

use LogicException;

/**
 * Words and triggers of the script language registered against the rules, such as two classes with one word.
 */
final class ScriptKeywordRefused extends LogicException
{
    /**
     * Two classes with the same words, naming both.
     */
    public static function duplicateWords(string $words, string $first, string $second): self
    {
        return new self("Two script keywords have the words {$words}: {$first} and {$second}.");
    }

    /**
     * Two triggers with the same full name, naming both.
     */
    public static function duplicateTrigger(string $name, string $first, string $second): self
    {
        return new self("Two script triggers have the name {$name}: {$first} and {$second}.");
    }
}
