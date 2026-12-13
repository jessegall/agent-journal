<?php

declare(strict_types=1);

namespace Domain\Memory\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a memory is refused.
 */
final class MemoryRefused extends DomainRefusal
{
    /**
     * The refusal for moving a memory that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('memory.ended', "Memory {$number} has ended; it cannot move to {$status}.");
    }

    /**
     * The refusal for weighing a memory that belongs to another actor.
     */
    public static function notOwned(int $number): self
    {
        return new self('memory.not_owned', "Memory {$number} belongs to another actor.");
    }
}
