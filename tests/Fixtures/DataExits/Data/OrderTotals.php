<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Data;

use Spatie\LaravelData\Data;

/**
 * Used only inside the code, so it is a Dto.
 */
final class OrderTotals extends Data
{
    public function __construct(public readonly int $total) {}
}
