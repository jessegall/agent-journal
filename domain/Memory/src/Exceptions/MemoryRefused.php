<?php

declare(strict_types=1);

namespace Domain\Memory\Exceptions;

use RuntimeException;

/**
 * Thrown when a change to a memory is refused; it has a refusal code.
 */
final class MemoryRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * The refusal for a memory's text that is empty or too long.
     */
    public static function invalidText(string $value): self
    {
        return new self('memory.invalid_text', "A memory's text holds 1 to 400 characters, not \"{$value}\".");
    }

    /**
     * The refusal for moving a memory that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('memory.ended', "Memory {$number} has ended; it cannot move to {$status}.");
    }

    /**
     * The refusal for a weight outside 0 to 9.
     */
    public static function invalidWeight(int $weight): self
    {
        return new self('memory.invalid_weight', "A memory's weight is from 0 to 9, not {$weight}.");
    }

    /**
     * The refusal for weighing a memory that belongs to another actor.
     */
    public static function notOwned(int $number): self
    {
        return new self('memory.not_owned', "Memory {$number} belongs to another actor.");
    }
}
