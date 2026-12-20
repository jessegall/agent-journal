<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

use Override;

/**
 * The top shelf.
 */
final readonly class TopShelf implements LampShelf
{
    private const array SHADES = [Shade::class];

    #[Override]
    public function bulbs(): array
    {
        return ['bulb' => Bulb::class];
    }

    #[Override]
    public function shades(): array
    {
        return [...self::SHADES];
    }

    #[Override]
    public function sockets(): array
    {
        return [];
    }
}
