<?php

declare(strict_types=1);

namespace Domain\Chat\Exceptions;

use LogicException;

/**
 * Refuses a journal in which two marks share a key or a tool.
 */
final class ToolMarkConflict extends LogicException
{
    /**
     * Refuses a tool two marks name.
     */
    public static function twoMarks(string $tool, string $first, string $second): self
    {
        return new self("{$tool} is claimed by both {$first} and {$second}: give it one mark.");
    }

    /**
     * Refuses a mark key two domains give.
     */
    public static function sameKey(string $key, string $first, string $second): self
    {
        return new self("The mark key {$key} is given by both {$first} and {$second}: give each its own key.");
    }
}
