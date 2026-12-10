<?php

declare(strict_types=1);

namespace Domain\Skills\Exceptions;

use RuntimeException;

/**
 * A skill refused a change, with the refusal code a caller answers by.
 */
final class SkillRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * The refusal for a skill's name that is empty or too long.
     */
    public static function invalidName(string $value): self
    {
        return new self('skill.invalid_name', "A skill's name holds 1 to 120 characters, not \"{$value}\".");
    }
}
