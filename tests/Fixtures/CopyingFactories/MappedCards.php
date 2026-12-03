<?php

declare(strict_types=1);

namespace Tests\Fixtures\CopyingFactories;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;

/**
 * A card renamed by attribute needs no factory; one whose factory derives a field passes too.
 */
final class MappedCards extends Data
{
    public function __construct(
        #[MapInputName('guest_name')]
        public readonly string $guestName,
        public readonly int $weeks,
    ) {}

    public static function fromVisit(Visit $visit): self
    {
        return self::from(['guestName' => $visit->guest_name, 'weeks' => intdiv($visit->nights, 7)]);
    }
}
