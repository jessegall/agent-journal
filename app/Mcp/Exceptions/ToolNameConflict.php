<?php

declare(strict_types=1);

namespace App\Mcp\Exceptions;

use LogicException;

/**
 * Refuses two tools of one name, as an agent calls a tool by its name.
 */
final class ToolNameConflict extends LogicException
{
    /**
     * Refuses a tool name two tool classes share.
     */
    public static function twoTools(string $name, string $first, string $second): self
    {
        return new self("The tool name {$name} is used by both {$first} and {$second}.");
    }
}
