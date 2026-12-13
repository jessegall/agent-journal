<?php

declare(strict_types=1);

namespace App\Http\Menus\Exceptions;

use LogicException;

/**
 * Menus registered against the rules, such as two menus of one key.
 */
final class ContextMenuRefused extends LogicException
{
    /**
     * Two menus under one key, naming both.
     */
    public static function duplicateKey(string $key, string $first, string $second): self
    {
        return new self("Two menus have the key {$key}: {$first} and {$second}.");
    }
}
