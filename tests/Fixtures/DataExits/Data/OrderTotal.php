<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Data;

use Spatie\LaravelData\Data;

/**
 * Used only inside the code, so it is a Dto.
 */
final class OrderTotal extends Data
{
    public function __construct(public readonly int $total) {}
}
