<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Include;

use Spatie\LaravelData\Data;

/**
 * A card with a field one view leaves out.
 */
final class Card extends Data
{
    public function __construct(
        public readonly string $title,
        public readonly string $note,
    ) {}
}
