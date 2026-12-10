<?php

declare(strict_types=1);

namespace Domain\Memory\Exceptions;

use RuntimeException;

/**
 * A memory refused a change, with the refusal code a caller answers by.
 */
final class MemoryRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    public static function invalidText(string $value): self
    {
        return new self('memory.invalid_text', "A memory's text holds 1 to 400 characters, not \"{$value}\".");
    }

    public static function ended(int $number, string $status): self
    {
        return new self('memory.ended', "Memory {$number} has ended; it cannot move to {$status}.");
    }
}
