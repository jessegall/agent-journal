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
        $package = yield 'package';

        return new ShipmentReceipt((string) $package);
    }
}
