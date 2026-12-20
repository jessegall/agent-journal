<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

use Tests\Fixtures\RefactorTools\FactAttributes\Stock;

/**
 * The top shelf.
 */
#[Stock(bulbs: ['bulb' => Bulb::class], shades: [...self::SHADES])]
final readonly class TopShelf implements LampShelf
{
    private const array SHADES = [Shade::class];
}
