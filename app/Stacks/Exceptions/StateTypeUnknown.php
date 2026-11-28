<?php

declare(strict_types=1);

namespace App\Stacks\Exceptions;

use InvalidArgumentException;

final class StateTypeUnknown extends InvalidArgumentException
{
    public static function forKey(string $typeKey): self
    {
        return new self("No state type is registered under {$typeKey}.");
    }

    public static function forClass(string $stateClass): self
    {
        return new self("No state type is registered for the class {$stateClass}.");
    }

    /**
     * @param  list<string>  $typeKeys
     */
    public static function sharedClass(string $stateClass, array $typeKeys): self
    {
        $keys = implode(', ', $typeKeys);

        return new self("{$stateClass} is registered under more than one type ({$keys}), so a pushed one names none.");
    }

    public static function forTicking(string $typeKey): self
    {
        return new self("The state type {$typeKey} does not tick.");
    }
}
