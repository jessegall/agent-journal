<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

/**
 * A red wire of the length of every rubber wire.
 */
final class RedWire extends RubberWire
{
    public static function colour(): string
    {
        return 'red';
    }
}
