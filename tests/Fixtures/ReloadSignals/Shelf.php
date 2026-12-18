<?php

declare(strict_types=1);

namespace Tests\Fixtures\ReloadSignals;

/**
 * A record that names no reload signal, in an empty list.
 */
final class Shelf
{
    /**
     * A shelf never changes.
     */
    public static function invalidatedBy(): array
    {
        return [];
    }
}
