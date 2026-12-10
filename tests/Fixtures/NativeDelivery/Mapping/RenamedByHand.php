<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Mapping;

use Spatie\LaravelData\Data;

/**
 * Renames its number in toArray() instead of with #[MapOutputName].
 */
final class RenamedByHand extends Data
{
    public function __construct(public readonly int $number) {}

    /** @return array{record_number: int} */
    public function toArray(): array
    {
        return ['record_number' => $this->number];
    }
}
