<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

use Override;

/**
 * One part.
 */
final class Bulb implements LampPart
{
    #[Override]
    public static function title(): string
    {
        return strtolower('Bulb');
    }

    #[Override]
    public static function places(): array
    {
        return ['top', 'side'];
    }

    #[Override]
    public static function isLoose(): bool
    {
        return false;
    }
}
