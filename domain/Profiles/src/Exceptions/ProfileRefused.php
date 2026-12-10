<?php

declare(strict_types=1);

namespace Domain\Profiles\Exceptions;

use RuntimeException;

/**
 * Thrown when a change to a profile is refused; it has a refusal code.
 */
final class ProfileRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * The refusal for a profile's name that is empty or too long.
     */
    public static function invalidName(string $value): self
    {
        return new self('profile.invalid_name', "A profile's name holds 1 to 120 characters, not \"{$value}\".");
    }
}
