<?php

declare(strict_types=1);

namespace Tests\Fixtures\CopyingFactories;

use Spatie\LaravelData\Data;

/**
 * A card whose factory only copies the visit's fields is listed.
 */
final class CopiedCard extends Data
{
    public function __construct(public readonly string $guestName, public readonly int $nights) {}

    public static function fromVisit(Visit $visit): self
    {
        return new self($visit->guest_name, $visit->nights);
    }
}
