<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Construction\Data;

use Spatie\LaravelData\Data;

/**
 * A receipt with its named constructor.
 */
final class Receipt extends Data
{
    public function __construct(public readonly int $total) {}

    public static function of(int $total): self
    {
        return new self($total);
    }
}
