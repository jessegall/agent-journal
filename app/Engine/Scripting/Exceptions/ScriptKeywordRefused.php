<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Exceptions;

use LogicException;

/**
 * Words of the script language registered against the rules, such as two classes with one word.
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
}
