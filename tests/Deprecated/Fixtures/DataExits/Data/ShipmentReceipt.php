<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Data;

use Spatie\LaravelData\Dto;

/**
 * Returned as a generator handler's receipt, so it is a Data.
 */
final class ShipmentReceipt extends Dto
{
    public function __construct(public readonly string $package) {}
}
