<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Commands;

use Generator;
use Tests\Fixtures\DataExits\Data\ShipmentReceipt;

/**
 * A handler that yields its children and returns its receipt from the generator.
 */
final class ShipHandler
{
    public function handle(): Generator
    {
        $parcel = yield 'parcel';

        return new ShipmentReceipt((string) $parcel);
    }
}
