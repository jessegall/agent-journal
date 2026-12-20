<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

use Override;

/**
 * One part.
 */
final class Shade implements LampPart
{
    #[Override]
    public static function title(): string
    {
        return __('lamps.shade');
    }

    #[Override]
    public static function places(): array
    {
        return ['top', 'side'];
    }

    #[Override]
    public static function isLoose(): bool
    {
        return true;
    }
}
