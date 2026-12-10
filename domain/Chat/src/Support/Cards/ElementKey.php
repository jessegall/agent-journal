<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use Domain\Chat\Enums\ElementType;
use Domain\Chat\Exceptions\DockCardInvalid;

/**
 * The check every element makes of its key: present, since siblings are told apart by it.
 *
 * @deprecated
 */
final class ElementKey
{
    public static function assertGiven(string $key, ElementType $type): void
    {
        if (self::hasBlankKey($key)) {
            throw DockCardInvalid::blankKey($type->value);
        }
    }

    private static function hasBlankKey(string $key): bool
    {
        return trim($key) === '';
    }
}
