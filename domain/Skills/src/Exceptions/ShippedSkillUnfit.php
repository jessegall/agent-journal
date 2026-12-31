<?php

declare(strict_types=1);

namespace Domain\Skills\Exceptions;

use LogicException;

/**
 * Thrown when a skill the journal ships names words no language file holds as it should.
 */
final class ShippedSkillUnfit extends LogicException
{
    /**
     * The refusal of a key no language has.
     */
    public static function noWords(string $key): self
    {
        return new self("No language file has words under {$key}.");
    }

    /**
     * The refusal of a key that holds no list of words in the language.
     */
    public static function wordsOf(string $key, string $language): self
    {
        return new self("{$key} holds no list of words in {$language}.");
    }
}
